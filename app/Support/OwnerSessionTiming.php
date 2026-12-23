<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;

final class OwnerSessionTiming
{
    private const DEADLINE = 'owner_idle_deadline';

    public static function renew(Session $session): void
    {
        $session->put(self::DEADLINE, now()->getTimestamp() + self::lifetime());
    }

    /**
     * @return array{expires_at: int, remaining_seconds: int, warning_seconds: int}|null
     */
    public static function snapshot(Session $session): ?array
    {
        $deadline = $session->get(self::DEADLINE);
        $time = now()->getTimestamp();

        if (! is_int($deadline) || $deadline <= $time) {
            return null;
        }

        return [
            'expires_at' => $deadline,
            'remaining_seconds' => $deadline - $time,
            'warning_seconds' => min(300, intdiv(self::lifetime(), 2)),
        ];
    }

    private static function lifetime(): int
    {
        return config('session.lifetime') * 60;
    }
}
