<?php

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Support\Monitoring\MonitorProbeSnapshot;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

function makeInMemoryMonitor(array $overrides = []): Monitor
{
    $monitor = new Monitor;
    $monitor->forceFill(array_merge([
        'id' => 42,
        'url' => 'https://status.example.test/health',
        'check_interval_minutes' => 5,
        'timeout_seconds' => 10,
        'expected_status_code_min' => 200,
        'expected_status_code_max' => 299,
        'is_active' => true,
        'status' => MonitorStatus::OPERATIONAL,
        'consecutive_failures' => 0,
        'consecutive_successes' => 2,
        'revision' => 3,
        'updated_at' => CarbonImmutable::parse('2026-12-01 12:00:00', 'UTC'),
    ], $overrides));

    return $monitor;
}

test('fromMonitor normalizes scheme, floors non-positive revisions to 1, and records UTC timestamp', function () {
    $httpMonitor = makeInMemoryMonitor([
        'url' => 'HTTP://app.example.test:8080/ping',
        'revision' => 0,
        'updated_at' => CarbonImmutable::parse('2026-12-01 12:30:00', 'UTC'),
    ]);

    $snapshot = MonitorProbeSnapshot::fromMonitor($httpMonitor);

    expect($snapshot->monitorId)->toBe(42)
        ->and($snapshot->scheme)->toBe('http')
        ->and($snapshot->revision)->toBe(1)
        ->and($snapshot->updatedAtTimestamp)->toBe(CarbonImmutable::parse('2026-12-01 12:30:00', 'UTC')->getTimestamp());
});

test('fromMonitor defaults missing URL scheme to https and handles null revision and updated_at', function () {
    $monitor = makeInMemoryMonitor([
        'url' => 'example.test/no-scheme',
        'revision' => null,
        'updated_at' => null,
    ]);

    $snapshot = MonitorProbeSnapshot::fromMonitor($monitor);

    expect($snapshot->scheme)->toBe('https')
        ->and($snapshot->revision)->toBe(1)
        ->and($snapshot->updatedAtTimestamp)->toBeNull();
});

test('matchesLockedMonitor accepts identical state, older updated_at, and null locked updated_at', function () {
    $monitor = makeInMemoryMonitor();
    $snapshot = MonitorProbeSnapshot::fromMonitor($monitor);

    expect($snapshot->matchesLockedMonitor($monitor))->toBeTrue();
    expect($snapshot->matchesLockedMonitor(makeInMemoryMonitor([
        'updated_at' => CarbonImmutable::parse('2026-12-01 11:59:59', 'UTC'),
    ])))->toBeTrue();
    expect($snapshot->matchesLockedMonitor(makeInMemoryMonitor([
        'updated_at' => null,
    ])))->toBeTrue();
});

test('matchesLockedMonitor rejects inactive, paused, or mismatched revision rows', function (array $mutation) {
    $snapshot = MonitorProbeSnapshot::fromMonitor(makeInMemoryMonitor());
    $locked = makeInMemoryMonitor($mutation);

    expect($snapshot->matchesLockedMonitor($locked))->toBeFalse();
})->with([
    'inactive' => [['is_active' => false]],
    'paused status' => [['status' => MonitorStatus::PAUSED]],
    'higher revision' => [['revision' => 4]],
    'lower revision' => [['revision' => 2]],
    'null revision' => [['revision' => null]],
]);

test('matchesLockedMonitor rejects drift in any captured configuration or state field', function (array $mutation) {
    $snapshot = MonitorProbeSnapshot::fromMonitor(makeInMemoryMonitor());
    $locked = makeInMemoryMonitor($mutation);

    expect($snapshot->matchesLockedMonitor($locked))->toBeFalse();
})->with([
    'url changed' => [['url' => 'https://other.example.test/health']],
    'interval changed' => [['check_interval_minutes' => 10]],
    'timeout changed' => [['timeout_seconds' => 15]],
    'expected min changed' => [['expected_status_code_min' => 201]],
    'expected max changed' => [['expected_status_code_max' => 204]],
    'status changed' => [['status' => MonitorStatus::PENDING_DOWN]],
    'consecutive failures changed' => [['consecutive_failures' => 1]],
    'consecutive successes changed' => [['consecutive_successes' => 1]],
]);

test('matchesLockedMonitor rejects null-to-non-null and newer updated_at timestamps', function () {
    $nullTimestampSnapshot = MonitorProbeSnapshot::fromMonitor(makeInMemoryMonitor(['updated_at' => null]));
    expect($nullTimestampSnapshot->matchesLockedMonitor(makeInMemoryMonitor()))->toBeFalse();
    expect($nullTimestampSnapshot->matchesLockedMonitor(makeInMemoryMonitor(['updated_at' => null])))->toBeTrue();

    $snapshot = MonitorProbeSnapshot::fromMonitor(makeInMemoryMonitor());
    expect($snapshot->matchesLockedMonitor(makeInMemoryMonitor([
        'updated_at' => CarbonImmutable::parse('2026-12-01 12:00:01', 'UTC'),
    ])))->toBeFalse();
});
