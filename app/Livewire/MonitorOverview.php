<?php

namespace App\Livewire;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MonitorOverview extends Component
{
    private const PAGE_SIZE = 15;

    #[Locked]
    public string $cursor = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', Monitor::class);
    }

    public function showPage(mixed $cursor = ''): void
    {
        $this->cursor = '';

        if (! is_string($cursor) || strlen($cursor) > 128) {
            return;
        }

        $parameters = Cursor::fromEncoded($cursor)?->toArray();
        $id = $parameters['id'] ?? null;
        $direction = $parameters['_pointsToNextItems'] ?? null;

        if (is_int($id) && $id > 0 && is_bool($direction)
            && $cursor === (new Cursor(['id' => $id], $direction))->encode()) {
            $this->cursor = $cursor;
        }
    }

    public function render(): View
    {
        $owner = Auth::user();
        abort_unless($owner instanceof User, 403);
        $monitors = null;
        $summary = null;

        try {
            $monitors = Monitor::query()
                ->forOwner($owner)
                ->orderBy('id')
                ->cursorPaginate(self::PAGE_SIZE, [
                    'id', 'name', 'url', 'status', 'last_checked_at', 'last_latency_ms',
                ], cursor: $this->cursor);
        } catch (QueryException) {
            Log::warning('Unable to load the monitor overview.');
        }

        if ($monitors !== null) {
            try {
                $summary = $this->summarizeMonitors($owner);
            } catch (QueryException) {
                Log::warning('Unable to load the dashboard summary metrics.');
                $summary = null;
            }
        }

        return view('livewire.monitor-overview', [
            'monitors' => $monitors,
            'summary' => $summary,
        ]);
    }

    /**
     * Compute owner-scoped monitor status counts and recorded-check telemetry in one SQLite/MySQL-compatible grouped query.
     *
     * @return array{
     *     total: int,
     *     operational: int,
     *     down_and_degraded: int,
     *     degraded: int,
     *     down: int,
     *     recovering: int,
     *     paused: int,
     *     not_checked: int,
     *     checked_count: int,
     *     unchecked_telemetry_count: int,
     *     paused_unchecked_count: int,
     * }
     */
    private function summarizeMonitors(User $owner): array
    {
        $rows = Monitor::query()
            ->forOwner($owner)
            ->toBase()
            ->selectRaw('status, CASE WHEN last_checked_at IS NOT NULL THEN 1 ELSE 0 END AS has_checked_at, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->groupByRaw('CASE WHEN last_checked_at IS NOT NULL THEN 1 ELSE 0 END')
            ->get();

        $counts = [
            MonitorStatus::OPERATIONAL->value => 0,
            MonitorStatus::PENDING_DOWN->value => 0,
            MonitorStatus::DOWN->value => 0,
            MonitorStatus::PENDING_RECOVERY->value => 0,
            MonitorStatus::PAUSED->value => 0,
            MonitorStatus::UNKNOWN->value => 0,
        ];

        $checkedCount = 0;
        $uncheckedTelemetryCount = 0;
        $pausedUncheckedCount = 0;

        foreach ($rows as $row) {
            $statusValue = (string) $row->status;
            $aggregate = (int) $row->aggregate;
            $hasChecked = (int) $row->has_checked_at === 1;

            if (array_key_exists($statusValue, $counts)) {
                $counts[$statusValue] += $aggregate;
            }

            if ($hasChecked) {
                $checkedCount += $aggregate;
            } else {
                $uncheckedTelemetryCount += $aggregate;

                if ($statusValue === MonitorStatus::PAUSED->value) {
                    $pausedUncheckedCount += $aggregate;
                }
            }
        }

        $operational = $counts[MonitorStatus::OPERATIONAL->value];
        $degraded = $counts[MonitorStatus::PENDING_DOWN->value];
        $down = $counts[MonitorStatus::DOWN->value];
        $recovering = $counts[MonitorStatus::PENDING_RECOVERY->value];
        $paused = $counts[MonitorStatus::PAUSED->value];
        $notChecked = $counts[MonitorStatus::UNKNOWN->value];
        $downAndDegraded = $degraded + $down + $recovering;
        $total = $operational + $downAndDegraded + $paused + $notChecked;

        return [
            'total' => $total,
            'operational' => $operational,
            'down_and_degraded' => $downAndDegraded,
            'degraded' => $degraded,
            'down' => $down,
            'recovering' => $recovering,
            'paused' => $paused,
            'not_checked' => $notChecked,
            'checked_count' => $checkedCount,
            'unchecked_telemetry_count' => $uncheckedTelemetryCount,
            'paused_unchecked_count' => $pausedUncheckedCount,
        ];
    }
}
