<?php

use App\Enums\MonitorStatus;
use App\Support\Monitoring\MonitorStateTransition;

test('isConfirmedOutage returns true strictly for PENDING_DOWN to DOWN across all status pairs', function () {
    foreach (MonitorStatus::cases() as $previous) {
        foreach (MonitorStatus::cases() as $next) {
            $expected = $previous === MonitorStatus::PENDING_DOWN && $next === MonitorStatus::DOWN;
            expect(MonitorStateTransition::isConfirmedOutage($previous, $next))->toBe($expected);
        }
    }
});

test('isConfirmedRecovery returns true strictly for PENDING_RECOVERY to OPERATIONAL across all status pairs', function () {
    foreach (MonitorStatus::cases() as $previous) {
        foreach (MonitorStatus::cases() as $next) {
            $expected = $previous === MonitorStatus::PENDING_RECOVERY && $next === MonitorStatus::OPERATIONAL;
            expect(MonitorStateTransition::isConfirmedRecovery($previous, $next))->toBe($expected);
        }
    }
});

test('throws LogicException when attempting to transition a paused monitor', function (bool $checkSucceeded) {
    $transition = new MonitorStateTransition;

    expect(fn () => $transition->apply(MonitorStatus::PAUSED, 0, 0, $checkSucceeded))
        ->toThrow(LogicException::class, 'Cannot transition a paused monitor state without resuming it first.');
})->with([
    'success outcome' => true,
    'failure outcome' => false,
]);

test('computes deterministic N=2 outage and M=2 recovery transitions including flapping and counter increments', function (
    MonitorStatus $current,
    int $failures,
    int $successes,
    bool $succeeded,
    MonitorStatus $expectedNext,
    int $expectedFailures,
    int $expectedSuccesses,
    bool $expectedChanged,
) {
    $result = (new MonitorStateTransition)->apply($current, $failures, $successes, $succeeded);

    expect($result->nextStatus)->toBe($expectedNext)
        ->and($result->consecutiveFailures)->toBe($expectedFailures)
        ->and($result->consecutiveSuccesses)->toBe($expectedSuccesses)
        ->and($result->statusChanged)->toBe($expectedChanged);
})->with([
    'unknown to operational on success' => [MonitorStatus::UNKNOWN, 0, 0, true, MonitorStatus::OPERATIONAL, 0, 1, true],
    'unknown to pending down on failure' => [MonitorStatus::UNKNOWN, 0, 0, false, MonitorStatus::PENDING_DOWN, 1, 0, true],
    'operational stays operational and increments successes' => [MonitorStatus::OPERATIONAL, 0, 4, true, MonitorStatus::OPERATIONAL, 0, 5, false],
    'operational to pending down on first failure' => [MonitorStatus::OPERATIONAL, 0, 5, false, MonitorStatus::PENDING_DOWN, 1, 0, true],
    'pending down recovers immediately on success' => [MonitorStatus::PENDING_DOWN, 1, 0, true, MonitorStatus::OPERATIONAL, 0, 1, true],
    'pending down confirms outage on second failure' => [MonitorStatus::PENDING_DOWN, 1, 0, false, MonitorStatus::DOWN, 2, 0, true],
    'down stays down and increments failures' => [MonitorStatus::DOWN, 3, 0, false, MonitorStatus::DOWN, 4, 0, false],
    'down enters pending recovery on first success' => [MonitorStatus::DOWN, 4, 0, true, MonitorStatus::PENDING_RECOVERY, 0, 1, true],
    'pending recovery confirms operational on second success' => [MonitorStatus::PENDING_RECOVERY, 0, 1, true, MonitorStatus::OPERATIONAL, 0, 2, true],
    'pending recovery flaps back to down resetting failures to one' => [MonitorStatus::PENDING_RECOVERY, 0, 1, false, MonitorStatus::DOWN, 1, 0, true],
    'negative success counter clamped when evaluating pending recovery' => [MonitorStatus::PENDING_RECOVERY, 0, -3, true, MonitorStatus::PENDING_RECOVERY, 0, 1, false],
    'negative failure counter clamped when evaluating pending down' => [MonitorStatus::PENDING_DOWN, -3, 0, false, MonitorStatus::PENDING_DOWN, 1, 0, false],
    'negative success counter clamped when operational' => [MonitorStatus::OPERATIONAL, 0, -5, true, MonitorStatus::OPERATIONAL, 0, 1, false],
    'negative failure counter clamped when down' => [MonitorStatus::DOWN, -2, 0, false, MonitorStatus::DOWN, 1, 0, false],
]);
