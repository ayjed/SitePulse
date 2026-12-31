<?php

use App\Enums\IncidentNotificationType;
use App\Enums\IncidentStatus;
use App\Enums\NotificationDeliveryStatus;
use App\Models\Incident;
use App\Models\IncidentNotification;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

uses(TestCase::class);

// Run explicitly after migrating a disposable schema. The workers need committed rows.
beforeEach(function () {
    expect(app()->environment('testing'))->toBeTrue()
        ->and(DB::getDriverName())->toBe('mariadb')
        ->and(DB::getDatabaseName())->toBe('sitepulse_test')
        ->and(DB::scalar('select version()'))->toContain('MariaDB')
        ->and(DB::scalar('select current_user()'))->toStartWith('sitepulse_ci@')
        ->and(User::count())->toBe(0)
        ->and(IncidentNotification::count())->toBe(0);
});

test('MariaDB persists and invalidates database sessions across connections', function () {
    $id = Str::random(40);
    $data = Str::random(64);
    $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', 30);
    $connection = DB::scalar('select connection_id()');

    try {
        expect($handler->write($id, $data))->toBeTrue();
        DB::disconnect();
        expect(DB::scalar('select connection_id()'))->not->toBe($connection);
        $reader = new DatabaseSessionHandler(DB::connection(), 'sessions', 30);
        expect($reader->read($id))->toBe($data);
        $reader->destroy($id);
        DB::disconnect();
        expect($handler->read($id))->toBe('');
    } finally {
        $handler->destroy($id);
    }
});

test('MariaDB enforces one open incident and a single winner for simultaneous outbox claims', function (bool $expired) {
    $workers = [];
    $owner = User::factory()->owner()->create(['email' => 'owner@example.test']);

    try {
        $monitor = Monitor::factory()->for($owner)->down()->create();
        $incident = Incident::create([
            'monitor_id' => $monitor->id,
            'open_monitor_id' => $monitor->id,
            'started_at' => now(),
            'root_cause' => 'HTTP 503',
            'status' => IncidentStatus::OPEN,
        ]);
        expect(fn () => $incident->replicate()->save())->toThrow(UniqueConstraintViolationException::class);

        $event = IncidentNotification::create([
            'monitor_id' => $monitor->id,
            'incident_id' => $incident->id,
            'type' => IncidentNotificationType::DOWN,
            'event_key' => "incident:{$incident->id}:down",
            'channel' => 'mail',
            'recipient' => $owner->email,
            'subject' => 'Synthetic outage',
            'delivery_status' => $expired ? NotificationDeliveryStatus::SENDING : NotificationDeliveryStatus::PENDING,
            'claim_version' => $expired ? 1 : 0,
            'attempts' => $expired ? 1 : 0,
            'claimed_at' => $expired ? now()->subHours(2) : null,
            'claim_token' => $expired ? (string) Str::uuid() : null,
        ]);
        $duplicate = $event->replicate();
        $duplicate->event_key = 'different-event-key';
        expect(fn () => $duplicate->save())->toThrow(UniqueConstraintViolationException::class);

        // Hold each independent dispatcher after its candidate SELECT, before its conditional UPDATE.
        $connections = [];
        for ($i = 0; $i < 2; $i++) {
            $input = new InputStream;
            $worker = new Process([PHP_BINARY, base_path('tests/Support/mariadb-claim.php')], base_path(), [
                'APP_ENV' => 'testing',
            ]);
            $workers[] = [$worker, $input];
            $worker->setInput($input)->setTimeout(30)->start();
            $ready = $worker->waitUntil(fn () => str_contains($worker->getOutput(), "\n"));
            expect($ready)->toBeTrue()
                ->and($worker->getOutput())->toMatch('/^ready:[0-9]+\n$/');
            $connections[] = $worker->getOutput();
        }
        expect($connections[0])->not->toBe($connections[1]);

        foreach ($workers as [, $input]) {
            $input->write("claim\n");
            $input->close();
        }
        $results = [];
        foreach ($workers as [$worker]) {
            expect($worker->wait())->toBe(0);
            $results[] = explode("\n", $worker->getOutput())[1];
        }
        sort($results);
        expect($results)->toBe(['0:0', '1:1'])
            ->and($event->refresh()->delivery_status)->toBe(NotificationDeliveryStatus::SENT)
            ->and($event->attempts)->toBe($expired ? 2 : 1)
            ->and($event->claim_version)->toBe($expired ? 2 : 1)
            ->and($event->claim_token)->toBeNull();
    } finally {
        foreach ($workers as [$worker, $input]) {
            $input->close();
            $worker->stop(1);
        }
        $owner->delete();
    }
})->with(['pending' => false, 'expired lease' => true]);
