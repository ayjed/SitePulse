<?php

namespace App\Support\Console;

/**
 * Parses and validates bounded CLI option values without silent integer overflow.
 */
final class CliOption
{
    /**
     * Parse a strictly positive base-10 integer without leading zeros or 64-bit overflow.
     */
    public static function parsePositiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if (preg_match('/^[1-9][0-9]*$/', $trimmed) !== 1) {
            return null;
        }

        $parsed = filter_var($trimmed, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $parsed === false ? null : $parsed;
    }
}
