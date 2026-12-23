<?php

namespace App\Support\Dashboard;

use App\Models\CheckResult;
use Illuminate\Database\Eloquent\Collection;

final class LatencyChart
{
    /**
     * @param  Collection<int, CheckResult>  $samples  Newest-first samples.
     * @return array{
     *     samples: Collection<int, CheckResult>,
     *     points: list<array{x: float, y: float}>,
     *     segments: list<string>,
     *     missingCount: int,
     *     maximum: int,
     *     lowest: ?int,
     *     highest: ?int,
     * }
     */
    public static function from(Collection $samples): array
    {
        $samples = $samples->reverse()->values();
        $first = $samples->first()?->checked_at?->getTimestamp();
        $last = $samples->last()?->checked_at?->getTimestamp();
        $span = ($first === null || $last === null) ? 0 : $last - $first;
        $values = $samples->pluck('latency_ms')->filter(fn (?int $value): bool => $value !== null);
        $maximum = max(20, (int) ceil(($values->max() ?? 0) / 20) * 20);

        $points = [];
        $segments = [];
        $currentSegment = [];
        $missingCount = 0;

        foreach ($samples as $sample) {
            if ($sample->latency_ms === null) {
                $missingCount++;
                if (count($currentSegment) >= 2) {
                    $segments[] = 'M '.implode(' L ', array_map(
                        static fn (array $point): string => "{$point['x']} {$point['y']}",
                        $currentSegment,
                    ));
                }
                $currentSegment = [];

                continue;
            }

            $timestamp = $sample->checked_at?->getTimestamp();
            $point = [
                'x' => ($span === 0 || $first === null || $timestamp === null) ? 360.0 : round(8 + 704 * ($timestamp - $first) / $span, 2),
                'y' => round(152 - 144 * $sample->latency_ms / $maximum, 2),
            ];
            $points[] = $point;
            $currentSegment[] = $point;
        }

        if (count($currentSegment) >= 2) {
            $segments[] = 'M '.implode(' L ', array_map(
                static fn (array $point): string => "{$point['x']} {$point['y']}",
                $currentSegment,
            ));
        }

        return [
            'samples' => $samples,
            'points' => $points,
            'segments' => $segments,
            'missingCount' => $missingCount,
            'maximum' => $maximum,
            'lowest' => $values->min(),
            'highest' => $values->max(),
        ];
    }
}
