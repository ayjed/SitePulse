<?php

use App\Enums\IncidentNotificationType;
use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Models\CheckResult;
use App\Models\Incident;
use App\Models\IncidentNotification;
use App\Models\Monitor;
use App\Models\User;
use App\Support\Monitoring\CheckBatchPersister;
use App\Support\Monitoring\MonitorProbeSnapshot;
use App\Support\SafeHttp\SafeHttpCheckResult;
use App\Support\SafeHttp\SafeHttpFailureReason;
use App\Support\SafeHttp\SafeHttpResponse;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeOkResult(
    string $url = 'https://service.example.test/health',
    int $latencyMs = 45,
    ?DateTimeImmutable $tlsExpiresAt = null,
    int $redirectsFollowed = 0,
): SafeHttpCheckResult {
    return SafeHttpCheckResult::success(new SafeHttpResponse(
        finalUrl: $url,
        resolvedIp: '93.184.216.34',
        statusCode: 200,
        headers: [],
        body: '',
        bodyTruncated: false,
        bytesReceived: 0,
        latencyMs: $latencyMs,
        redirectsFollowed: $redirectsFollowed,
        tlsExpiresAt: $tlsExpiresAt,
    ), includeResponse: false);
}

test('persistBatch returns zero counters without touching the database for an empty batch', function () {
    $summary = app(CheckBatchPersister::class)->persistBatch([]);

    expect($summary)->toBe([
        'persisted' => 0,
        'staleDiscarded' => 0,
        'succeeded' => 0,
        'failed' => 0,
        'incidentsOpened' => 0,
        'incidentsResolved' => 0,
        'notificationsQueued' => 0,
        'tlsWarningsQueued' => 0,
    ])->and(CheckResult::query()->count())->toBe(0);
});

test('persistBatch discards a monitor deleted between snapshot capture and persistence', function () {
    $owner = User::factory()->owner()->create();
    $monitor = Monitor::factory()->for($owner)->operational()->create();
    $snapshot = MonitorProbeSnapshot::fromMonitor($monitor);
    $monitor->delete();

    $summary = app(CheckBatchPersister::class)->persistBatch([[
        'snapshot' => $snapshot,
        'result' => makeOkResult($monitor->url),
        'checkedAt' => CarbonImmutable::parse('2026-12-01 12:00:00', 'UTC'),
    ]]);

    expect($summary['persisted'])->toBe(0)
        ->and($summary['staleDiscarded'])->toBe(1)
        ->and(CheckResult::query()->count())->toBe(0);
});

test('persistBatch clears previously stored TLS metadata when persisting an http monitor check', function () {
    $owner = User::factory()->owner()->create();
    $monitor = Monitor::factory()->for($owner)->operational()->create([
        'url' => 'http://plain.example.test/health',
        'tls_expires_at' => CarbonImmutable::parse('2027-01-01 00:00:00', 'UTC'),
        'tls_last_checked_at' => CarbonImmutable::parse('2026-11-30 12:00:00', 'UTC'),
        'tls_warning_expires_at' => CarbonImmutable::parse('2026-12-10 00:00:00', 'UTC'),
    ]);

    $summary = app(CheckBatchPersister::class)->persistBatch([[
        'snapshot' => MonitorProbeSnapshot::fromMonitor($monitor),
        'result' => makeOkResult($monitor->url),
        'checkedAt' => CarbonImmutable::parse('2026-12-01 12:00:00', 'UTC'),
    ]]);

    $fresh = $monitor->fresh();
    expect($summary['persisted'])->toBe(1)
        ->and($summary['tlsWarningsQueued'])->toBe(0)
        ->and($fresh->tls_expires_at)->toBeNull()
        ->and($fresh->tls_last_checked_at)->toBeNull()
        ->and($fresh->tls_warning_expires_at)->toBeNull();
});

test('persistBatch queues TLS warning once, advances cycle on renewal, and re-arms for a subsequent expiring cert', function () {
    config()->set('sitepulse.tls_expiry_warning_days', 14);
    $owner = User::factory()->owner()->create();
    $monitor = Monitor::factory()->for($owner)->operational()->create([
        'url' => 'https://tls.example.test/health',
        'tls_warning_cycle' => 1,
    ]);
    $persister = app(CheckBatchPersister::class);

    $expiringSoon = new DateTimeImmutable('2026-12-10 00:00:00 UTC');
    $first = $persister->persistBatch([[
        'snapshot' => MonitorProbeSnapshot::fromMonitor($monitor->fresh()),
        'result' => makeOkResult($monitor->url, tlsExpiresAt: $expiringSoon),
        'checkedAt' => CarbonImmutable::parse('2026-12-01 12:00:00', 'UTC'),
    ]]);

    $duplicate = $persister->persistBatch([[
        'snapshot' => MonitorProbeSnapshot::fromMonitor($monitor->fresh()),
        'result' => makeOkResult($monitor->url, tlsExpiresAt: $expiringSoon),
        'checkedAt' => CarbonImmutable::parse('2026-12-01 12:05:00', 'UTC'),
    ]]);

    $renewed = $persister->persistBatch([[
        'snapshot' => MonitorProbeSnapshot::fromMonitor($monitor->fresh()),
        'result' => makeOkResult($monitor->url, tlsExpiresAt: new DateTimeImmutable('2027-03-01 00:00:00 UTC')),
        'checkedAt' => CarbonImmutable::parse('2026-12-01 12:10:00', 'UTC'),
    ]]);

    $fresh = $monitor->fresh();
    expect($first['tlsWarningsQueued'])->toBe(1)
        ->and($duplicate['tlsWarningsQueued'])->toBe(0)
        ->and($renewed['tlsWarningsQueued'])->toBe(0)
        ->and($fresh->tls_warning_expires_at)->toBeNull()
        ->and($fresh->tls_warning_cycle)->toBe(2)
        ->and(IncidentNotification::query()->where('type', IncidentNotificationType::TLS_WARNING->value)->count())->toBe(1);
});

test('persistBatch discards a second entry for the same monitor revision within a single batch', function () {
    $owner = User::factory()->owner()->create();
    $monitor = Monitor::factory()->for($owner)->operational()->create();
    $snapshot = MonitorProbeSnapshot::fromMonitor($monitor);

    $summary = app(CheckBatchPersister::class)->persistBatch([
        [
            'snapshot' => $snapshot,
            'result' => makeOkResult($monitor->url, latencyMs: 50),
            'checkedAt' => CarbonImmutable::parse('2026-12-01 12:00:00', 'UTC'),
        ],
        [
            'snapshot' => $snapshot,
            'result' => makeOkResult($monitor->url, latencyMs: 90),
            'checkedAt' => CarbonImmutable::parse('2026-12-01 12:00:01', 'UTC'),
        ],
    ]);

    expect($summary['persisted'])->toBe(1)
        ->and($summary['staleDiscarded'])->toBe(1)
        ->and($monitor->fresh()->last_latency_ms)->toBe(50)
        ->and(CheckResult::query()->count())->toBe(1);
});

test('persistBatch opens an incident without queuing notification when the monitor user is not an owner', function () {
    $nonOwner = User::factory()->create(['is_owner' => false]);
    $monitor = Monitor::factory()->for($nonOwner)->pendingDown()->create();

    $summary = app(CheckBatchPersister::class)->persistBatch([[
        'snapshot' => MonitorProbeSnapshot::fromMonitor($monitor),
        'result' => SafeHttpCheckResult::failure(
            reason: SafeHttpFailureReason::TIMEOUT,
            errorMessage: 'Connection timed out.',
            finalUrl: $monitor->url,
            latencyMs: 5000,
        ),
        'checkedAt' => CarbonImmutable::parse('2026-12-01 12:00:00', 'UTC'),
    ]]);

    expect($summary['incidentsOpened'])->toBe(1)
        ->and($summary['notificationsQueued'])->toBe(0)
        ->and($monitor->fresh()->status)->toBe(MonitorStatus::DOWN)
        ->and(Incident::query()->where('status', IncidentStatus::OPEN->value)->count())->toBe(1)
        ->and(IncidentNotification::query()->count())->toBe(0);
});

test('persistBatch clamps negative latency and redirect counts to zero', function () {
    $owner = User::factory()->owner()->create();
    $monitor = Monitor::factory()->for($owner)->operational()->create();

    app(CheckBatchPersister::class)->persistBatch([[
        'snapshot' => MonitorProbeSnapshot::fromMonitor($monitor),
        'result' => makeOkResult($monitor->url, latencyMs: -25, redirectsFollowed: -3),
        'checkedAt' => CarbonImmutable::parse('2026-12-01 12:00:00', 'UTC'),
    ]]);

    $check = CheckResult::query()->sole();
    expect($monitor->fresh()->last_latency_ms)->toBe(0)
        ->and($check->latency_ms)->toBe(0)
        ->and($check->redirects_followed)->toBe(0);
});

test('sanitizeErrorMessage handles null, control characters, credential headers, and UTF-8 truncation', function () {
    expect(CheckBatchPersister::sanitizeErrorMessage(null))->toBeNull();
    expect(CheckBatchPersister::sanitizeErrorMessage(" \t\r\n\0 "))->toBe('Check failed.');

    $redacted = CheckBatchPersister::sanitizeErrorMessage(
        "http://tok@example.test\nCookie: sid=abc\tSet-Cookie: a=b\rX-Api-Key: secret123"
    );
    expect($redacted)->not->toContain('tok@')
        ->and($redacted)->not->toContain('sid=abc')
        ->and($redacted)->not->toContain('a=b')
        ->and($redacted)->not->toContain('secret123')
        ->and($redacted)->not->toContain("\n")
        ->and($redacted)->not->toContain("\t")
        ->and($redacted)->not->toContain("\r");

    $exact = str_repeat('é', CheckBatchPersister::MAX_ERROR_MESSAGE_LENGTH);
    expect(CheckBatchPersister::sanitizeErrorMessage($exact))->toBe($exact);

    $over = str_repeat('é', CheckBatchPersister::MAX_ERROR_MESSAGE_LENGTH + 10);
    $truncated = CheckBatchPersister::sanitizeErrorMessage($over);
    expect(mb_strlen((string) $truncated, 'UTF-8'))->toBe(CheckBatchPersister::MAX_ERROR_MESSAGE_LENGTH)
        ->and($truncated)->toEndWith('...');
});
