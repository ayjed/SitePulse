<?php

use App\Enums\IncidentNotificationType;
use App\Enums\NotificationDeliveryStatus;
use App\Mail\SitePulseAlertMail;
use App\Models\IncidentNotification;
use App\Models\Monitor;
use App\Models\User;
use App\Support\Monitoring\CheckBatchPersister;
use App\Support\Monitoring\MonitorProbeSnapshot;
use App\Support\Notifications\BoundedSmtpMailManager;
use App\Support\Notifications\NotificationDispatcher;
use App\Support\SafeHttp\SafeHttpCheckResult;
use App\Support\SafeHttp\SafeHttpResponse;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Process\Process;
use Tests\Support\AcknowledgedMailFake;
use Tests\Support\SmtpTestCertificate;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-28 12:00:00', 'UTC'));
    config([
        'sitepulse.alerts_enabled' => true,
        'mail.default' => 'smtp',
        'mail.mailers.smtp.url' => null,
        'mail.mailers.smtp.scheme' => null,
        'mail.mailers.smtp.require_tls' => true,
        'mail.mailers.smtp.host' => '127.0.0.1',
        'mail.mailers.smtp.username' => null,
        'mail.mailers.smtp.password' => null,
        'mail.mailers.smtp.timeout' => 1,
        'mail.from.address' => 'sender@example.test',
    ]);
});

function smtpContractEvent(?Monitor $monitor = null, ?string $recipient = null): IncidentNotification
{
    $monitor ??= Monitor::factory()->for(User::factory()->owner()->create(['email' => 'owner@example.test']))->create();

    return IncidentNotification::query()->create([
        'monitor_id' => $monitor->getKey(),
        'type' => IncidentNotificationType::DOWN,
        'event_key' => 'fixture:'.$monitor->getKey(),
        'channel' => 'mail',
        'recipient' => $recipient ?? $monitor->user->email,
        'subject' => 'Stored subject is ignored',
        'delivery_status' => NotificationDeliveryStatus::PENDING,
    ]);
}

function persistNotificationTlsObservation(Monitor $monitor, ?CarbonImmutable $expiry): void
{
    app(CheckBatchPersister::class)->persistBatch([[
        'snapshot' => MonitorProbeSnapshot::fromMonitor($monitor->fresh()),
        'result' => SafeHttpCheckResult::success(new SafeHttpResponse(
            finalUrl: $monitor->url,
            resolvedIp: '93.184.216.34',
            statusCode: 200,
            headers: [],
            body: '',
            bodyTruncated: false,
            bytesReceived: 0,
            latencyMs: 12,
            redirectsFollowed: 0,
            tlsExpiresAt: $expiry,
        )),
        'checkedAt' => CarbonImmutable::instance(now('UTC')),
    ]]);
}

/** @return array{Process, array<string, mixed>} */
function dispatchWithSmtpFixture(
    string $scenario,
    ?Closure $beforeDispatch = null,
    string $mode = 'starttls',
    string $certificate = 'trusted',
): array {
    $cert = SmtpTestCertificate::create($certificate);
    $fixture = new Process([PHP_BINARY, base_path('tests/Support/smtp-fixture-worker.php'), $scenario, $mode, $cert->bundlePath()]);
    $fixture->setTimeout(12);
    try {
        $fixture->start();
        $output = '';
        $ready = $fixture->waitUntil(static function (string $type, string $chunk) use (&$output): bool {
            $output .= $type === Process::OUT ? $chunk : '';

            return preg_match('/^PORT [0-9]+\r?\n/m', $output) === 1;
        });
        if (! $ready || preg_match('/^PORT ([0-9]+)\r?\n/m', $output, $matches) !== 1) {
            throw new RuntimeException('Local SMTP fixture did not become ready.');
        }

        config(['mail.mailers.smtp.port' => (int) $matches[1], 'mail.mailers.smtp.scheme' => $mode === 'implicit' ? 'smtps' : 'smtp']);
        $manager = app(BoundedSmtpMailManager::class);
        if ($certificate !== 'untrusted') {
            $stream = $manager->mailer('smtp')->getSymfonyTransport()->getStream();
            $options = $stream->getStreamOptions();
            // Trust only the disposable fixture CA on this socket. PHP still verifies chain and host.
            $options['ssl']['cafile'] = $cert->caPath();
            $stream->setStreamOptions($options);
        }
        $beforeDispatch?->__invoke($fixture);

        try {
            $result = app(NotificationDispatcher::class)->dispatchPending();
        } finally {
            // Disconnect before waiting for the controlled server's QUIT handler.
            $manager->purge('smtp');
        }
        $fixture->wait();

        return [$fixture, $result];
    } finally {
        $fixture->stop(0);
        $cert->remove();
    }
}

test('constructs the actual bounded SMTP socket after resolving the environment and DSN', function (mixed $ordinary, ?string $url, float $expected) {
    config(['mail.mailers.smtp.timeout' => $ordinary, 'mail.mailers.smtp.url' => $url]);
    $manager = app(BoundedSmtpMailManager::class);
    expect(app('mail.manager'))->toBe($manager)
        ->and($manager->supportsAlerts())->toBeTrue()
        ->and($manager->mailer()->getSymfonyTransport()->isTlsRequired())->toBeTrue()
        ->and($manager->mailer()->getSymfonyTransport()->getStream()->getTimeout())->toBe($expected);
})->with([
    'ordinary' => [3, null, 3.0],
    'missing' => [null, null, 5.0],
    'invalid' => ['invalid', null, 5.0],
    'negative' => [PHP_INT_MIN, null, 1.0],
    'extreme' => [PHP_INT_MAX, null, 5.0],
    'DSN overrides ordinary' => [3, 'smtp://127.0.0.1:2525?timeout=2', 2.0],
    'DSN upper cap' => [3, 'smtp://127.0.0.1:2525?timeout=99999999999999999999', 5.0],
    'DSN invalid type' => [3, 'smtp://127.0.0.1:2525?timeout[]=2', 5.0],
    'DSN without timeout' => [3, 'smtp://127.0.0.1:2525', 3.0],
    'implicit TLS' => [3, 'smtps://127.0.0.1:2465?timeout=8&verify_peer=1', 5.0],
]);

test('resolves cached SMTP timeout and peer verification before building the transport', function (string $cachedOptions, string $expected) {
    $relativeCachePath = 'storage/framework/cache/smtp-'.bin2hex(random_bytes(8)).'.php';
    $cachePath = base_path($relativeCachePath);
    $environment = [
        'APP_CONFIG_CACHE' => $relativeCachePath,
        'APP_ENV' => 'production',
        'MAIL_MAILER' => 'smtp',
        'MAIL_SCHEME' => 'null',
        'MAIL_REQUIRE_TLS' => 'null',
        'MAIL_TIMEOUT' => '3',
        'MAIL_URL' => 'smtps://user:dsn-secret-canary@127.0.0.1:2465?'.$cachedOptions,
    ];
    try {
        $cache = new Process([PHP_BINARY, 'artisan', 'config:cache'], base_path(), $environment, timeout: 20);
        $cache->mustRun();
        $probe = new Process([PHP_BINARY, '-r', <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$manager = $app->make('mail.manager');
try {
    echo $manager->mailer()->getSymfonyTransport()->getStream()->getTimeout();
} catch (InvalidArgumentException $error) {
    echo $error->getMessage();
}
PHP,
        ], base_path(), array_replace($environment, ['MAIL_URL' => 'smtp://127.0.0.1:2525?timeout=1']), timeout: 20);
        $probe->mustRun();
        expect(trim($probe->getOutput()))->toBe($expected)
            ->and($probe->getErrorOutput())->toBe('');
    } finally {
        if (is_file($cachePath)) {
            unlink($cachePath);
        }
    }
})->with([
    'clamps the cached timeout' => ['timeout=17', '5'],
    'rejects cached peer verification opt-out' => ['timeout=17&verify_peer=0', 'SMTP certificate and hostname verification must remain enabled.'],
    'rejects cached conflicting schemes' => ['timeout=17&scheme=smtp', 'SMTP TLS schemes must agree.'],
    'rejects cached cleartext compatibility flag' => ['timeout=17&require_tls=false', 'SMTP requires implicit TLS or mandatory STARTTLS.'],
]);

test('rejects unsupported or invalid resolved mail configuration before claiming', function (string $mailer, ?string $url) {
    $event = smtpContractEvent();
    Log::spy();
    config(['mail.default' => $mailer, 'mail.mailers.smtp.url' => $url]);
    Mail::shouldReceive('to')->never();

    $report = app(NotificationDispatcher::class)->dispatchPending();
    expect($report['smtpConfigured'])->toBeFalse()
        ->and($report['claimed'])->toBe(0)
        ->and($event->refresh()->delivery_status)->toBe(NotificationDeliveryStatus::PENDING)
        ->and($event->attempts)->toBe(0);
    Log::shouldHaveReceived('warning')
        ->with('SitePulse notification dispatch skipped: valid SMTP configuration is required.')->once();
})->with([
    'array' => ['array', null],
    'log' => ['log', null],
    'failover' => ['failover', null],
    'Mailgun' => ['mailgun', null],
    'Postmark' => ['postmark', null],
    'Sendmail' => ['sendmail', null],
    'URL driver replacement' => ['smtp', 'smtp://user:dsn-secret-canary@127.0.0.1?driver=log'],
    'scheme replacement' => ['smtp', 'log://user:dsn-secret-canary@127.0.0.1?driver=smtp'],
    'malformed URL' => ['smtp', 'smtp://user:dsn-secret-canary@127.0.0.1:99999'],
    'implicit TLS peer verification disabled' => ['smtp', 'smtps://user:dsn-secret-canary@127.0.0.1:2465?verify_peer=false'],
    'STARTTLS peer verification disabled' => ['smtp', 'smtp://user:dsn-secret-canary@127.0.0.1:2587?require_tls=true&verify_peer=0'],
    'invalid peer verification value' => ['smtp', 'smtp://user:dsn-secret-canary@127.0.0.1:2587?verify_peer=invalid'],
]);

test('rejects a peer verification opt-out supplied directly in the SMTP mailer configuration', function () {
    config(['mail.mailers.smtp.verify_peer' => false]);

    expect(fn () => app(BoundedSmtpMailManager::class)->mailer())->toThrow(
        InvalidArgumentException::class,
        'SMTP certificate and hostname verification must remain enabled.',
    );
});

test('rejects a global recipient override before claiming an alert', function () {
    $event = smtpContractEvent();
    config(['mail.to' => ['address' => 'untrusted@example.test']]);
    Mail::shouldReceive('to')->never();

    expect(app(NotificationDispatcher::class)->dispatchPending()['smtpConfigured'])->toBeFalse()
        ->and($event->refresh()->delivery_status)->toBe(NotificationDeliveryStatus::PENDING);
});

test('reports a database failure in the actual notification command without disclosing database configuration', function () {
    $canary = 'sitepulse-db-path-canary-'.bin2hex(random_bytes(6));
    $dispatch = new Process([PHP_BINARY, 'artisan', 'sitepulse:dispatch-notifications', '--no-ansi'], base_path(), [
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'false',
        'APP_CONFIG_CACHE' => 'storage/framework/cache/'.$canary.'.php',
        'CACHE_STORE' => 'array',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => sys_get_temp_dir().'/'.$canary.'/missing.sqlite',
        'DB_URL' => '',
        'LOG_CHANNEL' => 'stderr',
        'MAIL_MAILER' => 'smtp',
        'MAIL_SCHEME' => 'smtps',
        'MAIL_REQUIRE_TLS' => 'null',
        'MAIL_URL' => '',
        'SITEPULSE_ALERTS_ENABLED' => 'true',
    ], timeout: 20);
    $dispatch->run();

    expect($dispatch->getExitCode())->toBe(1)
        ->and($dispatch->getOutput())->toContain('Notification dispatch aborted after a database error.')
        ->and($dispatch->getErrorOutput())->toContain('SitePulse notification dispatch aborted after a database error.')
        ->and($dispatch->getOutput().$dispatch->getErrorOutput())->not->toContain($canary);
});

test('rejects insecure and conflicting effective TLS requirements before an event claim', function (array $settings) {
    $event = smtpContractEvent();
    config($settings);
    Mail::shouldReceive('to')->never();

    expect(app(NotificationDispatcher::class)->dispatchPending()['smtpConfigured'])->toBeFalse()
        ->and($event->refresh()->delivery_status)->toBe(NotificationDeliveryStatus::PENDING)
        ->and($event->attempts)->toBe(0)
        ->and($event->claim_version)->toBe(0);
})->with([
    'plain config' => [['mail.mailers.smtp.require_tls' => null]],
    'port alone' => [['mail.mailers.smtp.require_tls' => null, 'mail.mailers.smtp.port' => 465]],
    'opportunistic DSN' => [['mail.mailers.smtp.require_tls' => null, 'mail.mailers.smtp.url' => 'smtp://127.0.0.1:2587']],
    'disabled STARTTLS' => [['mail.mailers.smtp.url' => 'smtp://127.0.0.1:2587?auto_tls=false']],
    'malformed STARTTLS flag' => [['mail.mailers.smtp.url' => 'smtp://127.0.0.1:2587?auto_tls[]=true']],
    'disabled required TLS' => [['mail.mailers.smtp.url' => 'smtp://127.0.0.1:2587?require_tls=false']],
    'malformed required TLS' => [['mail.mailers.smtp.url' => 'smtp://127.0.0.1:2587?require_tls=maybe']],
    'disabled hostname verification' => [['mail.mailers.smtp.url' => 'smtps://127.0.0.1:2465?verify_peer_name=0']],
    'malformed hostname verification' => [['mail.mailers.smtp.url' => 'smtps://127.0.0.1:2465?verify_peer_name[]=1']],
    'empty verification flag' => [['mail.mailers.smtp.url' => 'smtps://127.0.0.1:2465?verify_peer=']],
    'conflicting DSN scheme option' => [['mail.mailers.smtp.url' => 'smtps://127.0.0.1:2465?scheme=smtp']],
    'conflicting configured scheme' => [['mail.mailers.smtp.scheme' => 'smtp', 'mail.mailers.smtp.url' => 'smtps://127.0.0.1:2465']],
    'malformed configured scheme' => [['mail.mailers.smtp.scheme' => ['smtps']]],
]);

test('observes real loopback SMTP acknowledgement and failure boundaries', function (string $scenario, string $milestone, ?string $error, bool $retries) {
    $event = smtpContractEvent();
    Log::spy();
    [$fixture, $result] = dispatchWithSmtpFixture($scenario);
    $event->refresh();
    expect($fixture->getExitCode())->toBe(0)
        ->and($fixture->getOutput())->toContain($milestone)
        ->and($result['claimed'])->toBe(1)
        ->and($result['sent'])->toBe($error === null ? 1 : 0)
        ->and($event->is_success)->toBe($error === null)
        ->and($event->error_message)->toBe($error)
        ->and($event->next_attempt_at?->utc()->format('H:i:s'))->toBe($retries ? '12:01:00' : null);

    if ($error !== null) {
        Log::shouldHaveReceived('warning')->once()->withArgs(static fn ($message, $context): bool => $message === 'SitePulse alert notification delivery failed.'
            && $context['error'] === $error
            && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'smtp-reply-canary'));
    }
})->with([
    'positive DATA reply' => ['accept', 'ACKNOWLEDGED', null, false],
    'temporary RCPT reply' => ['temporary', 'RCPT_RECEIVED', NotificationDispatcher::SMTP_TEMPORARY_REJECTION, true],
    'permanent RCPT reply' => ['permanent', 'RCPT_RECEIVED', NotificationDispatcher::SMTP_PERMANENT_REJECTION, false],
    'connection refused' => ['refused', 'LISTENER_CLOSED', NotificationDispatcher::SMTP_UNCONFIRMED, true],
    'disconnect before acceptance' => ['close', 'CLOSED_BEFORE_GREETING', NotificationDispatcher::SMTP_UNCONFIRMED, true],
    'socket inactivity' => ['timeout', 'CLIENT_CLOSED_WITHOUT_GREETING', NotificationDispatcher::SMTP_UNCONFIRMED, true],
    'disconnect after DATA' => ['ambiguous', 'DATA_RECEIVED', NotificationDispatcher::SMTP_UNCONFIRMED, true],
]);

test('sends the SMTP envelope only after authenticated TLS and rejects invalid certificates', function (
    string $scenario,
    string $mode,
    string $certificate,
    string $milestone,
    bool $accepted,
) {
    $event = smtpContractEvent();
    [$fixture, $result] = dispatchWithSmtpFixture($scenario, mode: $mode, certificate: $certificate);
    $output = $fixture->getOutput();

    expect($fixture->getExitCode())->toBe(0)
        ->and($output)->toMatch($milestone)
        ->and($output)->not->toContain('PLAINTEXT_ENVELOPE')
        ->and($result['sent'])->toBe($accepted ? 1 : 0)
        ->and($event->refresh()->is_success)->toBe($accepted);

    if ($accepted) {
        expect($output)->toContain("TLS_ACTIVE\nENCRYPTED_ENVELOPE\n")
            ->and($output)->toContain('ACKNOWLEDGED');
    } else {
        expect($output)->not->toContain('ENCRYPTED_ENVELOPE')
            ->and($event->error_message)->toBe(NotificationDispatcher::SMTP_UNCONFIRMED);
    }
})->with([
    'matching implicit TLS' => ['accept', 'implicit', 'trusted', '/^TLS_ACTIVE\r?$/m', true],
    'matching mandatory STARTTLS' => ['accept', 'starttls', 'trusted', '/^TLS_ACTIVE\r?$/m', true],
    'untrusted implicit TLS leaf' => ['accept', 'implicit', 'untrusted', '/^TLS_(?:ACTIVE|REJECTED)\r?$/m', false],
    'STARTTLS host mismatch' => ['accept', 'starttls', 'mismatch', '/^TLS_(?:ACTIVE|REJECTED)\r?$/m', false],
    'expired implicit TLS leaf' => ['accept', 'implicit', 'expired', '/^TLS_(?:ACTIVE|REJECTED)\r?$/m', false],
    'mandatory STARTTLS unavailable' => ['no-starttls', 'starttls', 'trusted', '/^STARTTLS_UNAVAILABLE\r?$/m', false],
]);

test('recovers an acknowledged SMTP send after an injected pre-commit database failure', function () {
    $event = smtpContractEvent();
    $interrupt = static function (Process $fixture): void {
        $interrupt = true;
        DB::connection()->beforeExecuting(static function ($sql, $bindings) use ($fixture, &$interrupt): void {
            if ($interrupt && str_starts_with(strtolower($sql), 'update') && str_contains($sql, 'incident_notifications')
                && in_array(NotificationDeliveryStatus::SENT->value, $bindings, true)) {
                $interrupt = false;
                expect($fixture->getOutput())->toContain('ACKNOWLEDGED');
                throw new RuntimeException('fixture: acknowledgement write interrupted with recipient-canary');
            }
        });
    };

    try {
        dispatchWithSmtpFixture('accept', $interrupt);
        $this->fail('Expected the acknowledgement write failure.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('SMTP accepted the notification but the acknowledgement write failed.')
            ->and($exception->getPrevious())->toBeNull();
    }
    expect($event->refresh()->delivery_status)->toBe(NotificationDeliveryStatus::SENDING)
        ->and($event->attempts)->toBe(1)
        ->and($event->sent_at)->toBeNull();

    $this->travel(61)->seconds();
    [$fixture, $result] = dispatchWithSmtpFixture('accept');
    expect($fixture->getOutput())->toContain('ACKNOWLEDGED')
        ->and($result['sent'])->toBe(1)
        ->and($event->refresh()->delivery_status)->toBe(NotificationDeliveryStatus::SENT)
        ->and($event->attempts)->toBe(2)
        ->and($event->claim_version)->toBe(2);
});

test('does not record acceptance when application mail events veto a send', function () {
    $event = smtpContractEvent();
    Event::listen(MessageSending::class, static fn (): bool => false);

    expect(app(NotificationDispatcher::class)->dispatchPending()['sent'])->toBe(0)
        ->and($event->refresh()->error_message)->toBe(NotificationDispatcher::SMTP_UNCONFIRMED)
        ->and($event->next_attempt_at?->utc()->format('H:i:s'))->toBe('12:01:00');
});

test('retries ambiguous and unstructured errors for 60 and 120 seconds and stops at the configured bound', function () {
    $event = smtpContractEvent();
    Mail::shouldReceive('to')->times(3)->with('owner@example.test')->andReturn(new class
    {
        public function send(mixed $message): never
        {
            throw new TransportException('550 arbitrary text connection failure credential-canary', 550);
        }
    });

    $dispatcher = app(NotificationDispatcher::class);
    foreach ([0 => '12:01:00', 60 => '12:03:00', 180 => null] as $seconds => $next) {
        $this->travelTo(CarbonImmutable::parse('2026-11-28 12:00:00', 'UTC')->addSeconds($seconds));
        expect($dispatcher->dispatchPending()['failed'])->toBe(1)
            ->and($event->refresh()->next_attempt_at?->format('H:i:s'))->toBe($next)
            ->and($event->error_message)->toBe(NotificationDispatcher::SMTP_UNCONFIRMED);
    }
    $this->travel(1)->day();
    config(['sitepulse.notification_max_attempts' => PHP_INT_MAX]);
    expect($dispatcher->dispatchPending()['claimed'])->toBe(0)
        ->and($event->refresh()->attempts)->toBe(3);
});

test('caps extreme retry configuration without overflowing the backoff calculation', function () {
    config([
        'sitepulse.notification_max_attempts' => PHP_INT_MAX,
        'sitepulse.notification_retry_backoff_seconds' => PHP_INT_MAX,
        'sitepulse.notification_claim_timeout_seconds' => PHP_INT_MAX,
    ]);
    $event = smtpContractEvent();
    $event->update(['attempts' => 8]);
    Mail::shouldReceive('to')->twice()->andThrow(new TransportException('fixture'));

    $dispatcher = app(NotificationDispatcher::class);
    expect($dispatcher->dispatchPending()['failed'])->toBe(1)
        ->and($event->refresh()->next_attempt_at?->getTimestamp())->toBe(now('UTC')->addSeconds(3600 * 256)->getTimestamp());
    $this->travelTo(CarbonImmutable::instance($event->next_attempt_at));
    expect($dispatcher->dispatchPending()['failed'])->toBe(1)
        ->and($event->refresh()->attempts)->toBe(10)
        ->and($event->next_attempt_at)->toBeNull();
});

test('uses the current eligible server-side recipient and rejects header-bearing addresses', function () {
    $event = smtpContractEvent(recipient: 'untrusted@example.test');
    AcknowledgedMailFake::install();
    $dispatcher = app(NotificationDispatcher::class);
    expect($dispatcher->dispatchPending()['sent'])->toBe(1);
    Mail::assertSent(SitePulseAlertMail::class, fn ($mail) => $mail->hasTo('owner@example.test') && ! $mail->hasTo('untrusted@example.test'));

    $owner = $event->monitor->user;
    $owner->forceFill(['email' => "owner@example.test\r\nBcc: injected@example.test"])->save();
    $invalid = smtpContractEvent(Monitor::factory()->for($owner)->create());
    expect($dispatcher->dispatchPending()['failed'])->toBe(1)
        ->and($invalid->refresh()->attempts)->toBe(1)
        ->and($invalid->next_attempt_at)->toBeNull();
    Mail::assertSentCount(1);
});

test('reconciles superseded TLS warnings using current persisted origin identity', function (string $change, bool $retryable) {
    AcknowledgedMailFake::install();
    $owner = User::factory()->owner()->create(['email' => 'owner@example.test']);
    $monitor = Monitor::factory()->for($owner)->operational()->create(['url' => 'https://origin.example.test/health']);
    $stamp = CarbonImmutable::instance(now('UTC'));
    persistNotificationTlsObservation($monitor, $stamp->addDays(5));
    $warning = IncidentNotification::query()->sole();
    if ($retryable) {
        $warning->update([
            'delivery_status' => NotificationDeliveryStatus::FAILED,
            'attempts' => 1,
            'next_attempt_at' => $stamp->addMinute(),
            'error_message' => NotificationDispatcher::SMTP_UNCONFIRMED,
        ]);
    }
    $this->travel(2)->minutes();

    match ($change) {
        'inside' => persistNotificationTlsObservation($monitor, $stamp->addDays(7)),
        'outside' => persistNotificationTlsObservation($monitor, $stamp->addDays(30)),
        'missing' => persistNotificationTlsObservation($monitor, null),
        'changed mailbox' => $owner->forceFill(['email' => 'different@example.test'])->save(),
        'ineligible owner' => $owner->forceFill(['is_owner' => false, 'owner_slot' => null])->save(),
        'paused' => $monitor->fresh()->pause(),
        'URL reset' => tap($monitor->fresh()->fill(['url' => 'https://replacement.example.test/']),
            static fn (Monitor $current) => $current->resetTelemetryForUrlChange(true),
        )->save(),
        'deleted' => $monitor->delete(),
        'shorter warning window' => config(['sitepulse.tls_expiry_warning_days' => 1]),
    };

    $result = app(NotificationDispatcher::class)->dispatchPending();
    if ($change === 'deleted') {
        expect($result['claimed'])->toBe(0);
        expect($warning->fresh())->toBeNull();
        Mail::assertNothingSent();

        return;
    }
    $warning->refresh();
    if ($change === 'missing') {
        expect($result['sent'])->toBe(1)
            ->and($warning->delivery_status)->toBe(NotificationDeliveryStatus::SENT);
    } else {
        expect($result['failed'])->toBe(1)
            ->and($warning->delivery_status)->toBe(NotificationDeliveryStatus::FAILED)
            ->and($warning->is_success)->toBeFalse()
            ->and($warning->sent_at)->toBeNull()
            ->and($warning->next_attempt_at)->toBeNull();
    }
    Mail::assertSentCount(in_array($change, ['inside', 'missing'], true) ? 1 : 0);
})->with([
    'verified replacement inside window' => ['inside', false],
    'verified replacement outside window' => ['outside', true],
    'missing current metadata preserves a retry' => ['missing', true],
    'changed owner mailbox' => ['changed mailbox', true],
    'ineligible owner' => ['ineligible owner', false],
    'paused' => ['paused', false],
    'changed URL' => ['URL reset', false],
    'deleted monitor cascades' => ['deleted', false],
    'shorter warning window' => ['shorter warning window', false],
]);

test('reads a concurrent certificate replacement after claiming the old warning', function () {
    AcknowledgedMailFake::install();
    $owner = User::factory()->owner()->create();
    $monitor = Monitor::factory()->for($owner)->operational()->create(['url' => 'https://origin.example.test/']);
    $stamp = CarbonImmutable::instance(now('UTC'));
    persistNotificationTlsObservation($monitor, $stamp->addDays(5));
    $warning = IncidentNotification::query()->sole();

    $claimed = $replaced = false;
    DB::connection()->beforeExecuting(static function ($sql, $bindings) use ($monitor, $stamp, &$claimed, &$replaced): void {
        if (! $replaced && str_contains($sql, 'incident_notifications')) {
            if ($claimed && str_starts_with(strtolower($sql), 'select')) {
                $replaced = true;
                persistNotificationTlsObservation($monitor, $stamp->addDays(30));
            } elseif (str_starts_with(strtolower($sql), 'update') && in_array(NotificationDeliveryStatus::SENDING->value, $bindings, true)) {
                $claimed = true;
            }
        }
    });

    expect(app(NotificationDispatcher::class)->dispatchPending()['failed'])->toBe(1)
        ->and($replaced)->toBeTrue()
        ->and($warning->refresh()->claim_version)->toBe(1)
        ->and($warning->error_message)->toBe(NotificationDispatcher::TLS_WARNING_SUPPRESSED);
    Mail::assertNothingSent();
});

test('strips userinfo before bounding displayed URLs and strips query and fragment data', function () {
    $longUserinfo = str_repeat('userinfo-canary', 21);
    $url = "https://{$longUserinfo}@site.example.test:8443/path?token=query-canary#fragment-canary";

    expect(SitePulseAlertMail::sanitizeDisplayUrl($url))->toBe('https://site.example.test:8443/path')
        ->and(SitePulseAlertMail::sanitizeDisplayUrl('https://site.example.test/'.str_repeat('x', 500)))->toHaveLength(255);
});
