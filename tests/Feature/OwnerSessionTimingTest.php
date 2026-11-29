<?php

use App\Http\Middleware\RequireOwnerPageToken;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Symfony\Component\Process\Process;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['session.driver' => 'database', 'session.lottery' => [0, 1]]);
    $this->freezeSecond();
});

function timingNewRequest(): void
{
    Auth::forgetGuards();
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');
}

function timingToken(string $id): string
{
    $payload = DB::table('sessions')->where('id', $id)->value('payload');

    return json_decode(base64_decode($payload), true, flags: JSON_THROW_ON_ERROR)['_token'];
}

function signInForTiming($test): array
{
    $owner = User::factory()->owner()->create(['password' => 'Fixture synthetic password']);
    $cookie = $test->post('/login', ['email' => $owner->email, 'password' => 'Fixture synthetic password'])
        ->assertRedirect('/dashboard')->getCookie(config('session.cookie'));
    $id = $cookie->getValue();
    $test->withCredentials()->withCookie(config('session.cookie'), $id);
    timingNewRequest();

    return [$id, timingToken($id), $owner];
}

test('database session status reports default timing without writing the record or cookies', function () {
    expect(config('session.lifetime'))->toBe(120);
    [$id, $token] = signInForTiming($this);
    $session = DB::table('sessions')->where('id', $id)->first();
    $expiredId = str_repeat('x', 40);
    DB::table('sessions')->insert([
        'id' => $expiredId,
        'payload' => '',
        'last_activity' => now()->subMinutes(121)->timestamp,
    ]);
    config(['session.lottery' => [1, 1]]);
    $this->travel(4)->minutes();
    $this->postJson('/session/status', headers: ['X-CSRF-TOKEN' => $token])
        ->assertOk()
        ->assertHeaderMissing('Set-Cookie')
        ->assertExactJson([
            'expires_at' => now()->addMinutes(116)->timestamp,
            'remaining_seconds' => 6960,
            'warning_seconds' => 300,
        ]);
    expect(DB::table('sessions')->where('id', $id)->first())->toEqual($session);
    expect(DB::table('sessions')->where('id', $expiredId)->exists())->toBeTrue();
});

test('owner mutations require a page token even for trusted same-origin requests', function () {
    [$id, $token, $owner] = signInForTiming($this);
    $monitor = Monitor::factory()->for($owner)->create();
    $this->app->bind(PreventRequestForgery::class, static function ($app) {
        return new class($app, $app->make('encrypter')) extends RequireOwnerPageToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };
    });

    $xsrfHeader = encrypt(CookieValuePrefix::create('XSRF-TOKEN', app('encrypter')->getKey()).$token, false);
    $headers = ['Sec-Fetch-Site' => 'same-origin', 'X-XSRF-TOKEN' => $xsrfHeader];
    $paths = [
        '/logout',
        route('monitors.pause', $monitor, absolute: false),
        '/'.ltrim(app(HandleRequests::class)->getUpdateUri(), '/'),
    ];

    foreach ($paths as $path) {
        $response = $this->postJson($path, headers: $headers + ['X-CSRF-TOKEN' => 'obsolete-page-token'])
            ->assertStatus(419);
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        timingNewRequest();
        $this->postJson($path, headers: $headers)->assertStatus(419);
        timingNewRequest();
    }
    expect(DB::table('sessions')->where('id', $id)->value('user_id'))->toBe($owner->id)
        ->and($monitor->fresh()->status)->toBe($monitor->status);
    $this->post('/logout', ['_token' => $token], $headers)->assertRedirect('/login');
    expect(DB::table('sessions')->where('id', $id)->exists())->toBeFalse();
});

test('owner can explicitly extend repeatedly without automatic deadline changes', function () {
    config(['session.lifetime' => 1]);
    [$id, $token] = signInForTiming($this);
    for ($step = 0; $step < 11; $step++) {
        $this->travel(30)->seconds();
        $headers = ['X-CSRF-TOKEN' => $token];
        $this->postJson('/session/status', headers: $headers)
            ->assertOk()->assertJsonPath('remaining_seconds', 30)->assertJsonPath('warning_seconds', 30);
        timingNewRequest();
        $response = $this->postJson('/session/extend', ['expires_at' => PHP_INT_MAX], $headers)
            ->assertOk()->assertJsonPath('remaining_seconds', 60);
        expect($response->headers->get('Cache-Control'))->toContain('no-store', 'private')
            ->and($response->getCookie(config('session.cookie'))->getValue())->toBe($id)
            ->and(timingToken($id))->toBe($token);
        timingNewRequest();
    }
});

test('background navigation cannot extend a deadline even while the framework updates storage', function () {
    config(['session.lifetime' => 1]);
    [$id, $token] = signInForTiming($this);
    $this->travel(40)->seconds();
    $this->get('/dashboard', ['Sec-Fetch-Mode' => 'cors', 'Sec-Fetch-Site' => 'same-origin'])->assertOk();
    expect(DB::table('sessions')->where('id', $id)->value('last_activity'))->toBe(now()->timestamp);
    timingNewRequest();
    $this->travel(20)->seconds();
    $this->postJson('/session/extend', headers: ['X-CSRF-TOKEN' => $token])->assertUnauthorized();
    timingNewRequest();
    $this->get('/dashboard')->assertRedirect('/login');
});

test('a user-activated same-origin navigation resets the idle deadline', function () {
    config(['session.lifetime' => 2]);
    [, $token] = signInForTiming($this);
    $this->travel(90)->seconds();
    $this->get('/dashboard', [
        'Sec-Fetch-Mode' => 'navigate', 'Sec-Fetch-User' => '?1', 'Sec-Fetch-Site' => 'same-origin',
    ])->assertOk();
    timingNewRequest();
    $this->postJson('/session/status', headers: ['X-CSRF-TOKEN' => $token])
        ->assertOk()->assertJsonPath('remaining_seconds', 120)->assertJsonPath('warning_seconds', 60);
});

test('a stale or missing page token cannot extend even with a trusted browser origin', function () {
    signInForTiming($this);
    foreach ([null, 'wrong-page-token'] as $token) {
        $headers = array_filter(['Sec-Fetch-Site' => 'same-origin', 'X-CSRF-TOKEN' => $token]);
        $response = $this->postJson('/session/extend', headers: $headers)->assertStatus(419);
        expect($response->headers->get('Cache-Control'))->toContain('no-store', 'private');
        timingNewRequest();
    }
    $this->get('/session/extend')->assertMethodNotAllowed();
});

test('owner timing rejects unauthorized, logged-out and revoked sessions', function () {
    $this->postJson('/session/extend')->assertUnauthorized();
    timingNewRequest();
    [$id, $token, $owner] = signInForTiming($this);
    $this->post('/logout')->assertRedirect('/login');
    expect(DB::table('sessions')->where('id', $id)->exists())->toBeFalse();
    timingNewRequest();
    $this->postJson('/session/extend', headers: ['X-CSRF-TOKEN' => $token])->assertUnauthorized();
    timingNewRequest();

    $cookie = $this->post('/login', ['email' => $owner->email, 'password' => 'Fixture synthetic password'])
        ->assertRedirect()->getCookie(config('session.cookie'));
    $newId = $cookie->getValue();
    $this->withCookie(config('session.cookie'), $newId);
    timingNewRequest();
    $this->postJson('/session/status', headers: ['Sec-Fetch-Site' => 'same-origin', 'X-CSRF-TOKEN' => $token])
        ->assertStatus(419);
    timingNewRequest();
    $owner->forceFill(['is_owner' => false, 'owner_slot' => null])->save();
    $this->postJson('/session/extend', headers: ['X-CSRF-TOKEN' => timingToken($newId)])->assertForbidden();
});

test('a second worker holds off session reads and writes until the OS lock is released', function () {
    [$id, $token] = signInForTiming($this);
    $headers = ['X-CSRF-TOKEN' => $token];
    $this->postJson('/session/status', headers: $headers)->assertOk();
    timingNewRequest();
    $stripe = substr(hash('sha256', $id), 0, 2);
    $path = storage_path('framework/session-locks/'.$stripe.'.lock');
    $locker = new Process([PHP_BINARY, '-r', <<<'PHP'
        $file = fopen($argv[1], 'c+b');
        if (! flock($file, LOCK_EX)) exit(1);
        echo 'locked';
        fflush(STDOUT);
        sleep(15);
        PHP, $path], timeout: 20);
    $locker->start();

    try {
        expect($locker->waitUntil(static fn ($type, $output) => str_contains($output, 'locked')))->toBeTrue();
        $before = DB::table('sessions')->where('id', $id)->first();
        $this->postJson('/session/extend', headers: $headers)->assertServiceUnavailable()->assertHeaderMissing('Set-Cookie');
        expect(DB::table('sessions')->where('id', $id)->first())->toEqual($before);
    } finally {
        $locker->stop(0);
    }

    timingNewRequest();
    $this->post('/logout')->assertRedirect('/login');
    timingNewRequest();
    $this->postJson('/session/extend', headers: $headers)->assertUnauthorized()->assertHeaderMissing('Set-Cookie');
    expect(DB::table('sessions')->where('id', $id)->exists())->toBeFalse();
});
