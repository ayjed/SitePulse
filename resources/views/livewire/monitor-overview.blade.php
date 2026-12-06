<div
    class="mt-6 space-y-6"
    x-data="{
        overviewPending: false,
        refreshingSummary: false,
        overviewStatus: '',
        async loadOverview(cursor) {
            if (this.overviewPending) return;
            this.overviewPending = true;
            this.refreshingSummary = cursor === undefined;
            try {
                if (cursor === undefined) await this.$wire.$refresh();
                else await this.$wire.showPage(cursor);
            } finally {
                this.overviewPending = false;
                this.refreshingSummary = false;
                this.overviewStatus = 'Monitor request finished.';
            }
        },
    }"
>
    <section aria-labelledby="dashboard-summary-heading">
        <h2 id="dashboard-summary-heading" class="sr-only">Monitor summary metrics</h2>

        @php
            $summaryUnavailable = $summary === null;
            $totalCount = $summary['total'] ?? null;
            $operationalCount = $summary['operational'] ?? null;
            $downAndDegradedCount = $summary['down_and_degraded'] ?? null;
            $pausedCount = $summary['paused'] ?? null;
            $notCheckedCount = $summary['not_checked'] ?? 0;
            $checkedCount = $summary['checked_count'] ?? 0;
            $uncheckedTelemetryCount = $summary['unchecked_telemetry_count'] ?? 0;
            $pausedUncheckedCount = $summary['paused_unchecked_count'] ?? 0;
        @endphp

        <div class="grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 lg:grid-cols-4 lg:gap-6">
            {{-- 1. Monitors --}}
            <div class="min-w-0 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] px-4 py-3">
                <p class="text-sm font-medium leading-5 text-[var(--sp-text-secondary)] md:text-base md:leading-6 md:text-[var(--sp-text-primary)]">
                    Monitors
                </p>
                <p
                    class="mt-1 text-2xl font-bold leading-8 text-[var(--sp-text-primary)] md:text-[32px] md:leading-10"
                    data-summary-value="total"
                    x-bind:class="{ 'hidden': refreshingSummary }"
                >
                    @if ($summaryUnavailable)
                        <span aria-label="Unavailable">—</span>
                    @else
                        {{ $totalCount }}
                    @endif
                </p>
                <p
                    class="mt-1 hidden text-2xl font-bold leading-8 text-[var(--sp-text-primary)] md:text-[32px] md:leading-10"
                    x-bind:class="{ 'hidden': !refreshingSummary }"
                    aria-hidden="true"
                >…</p>
                <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)]" x-bind:class="{ 'hidden': refreshingSummary }">
                    @if ($summaryUnavailable)
                        Summary unavailable
                    @elseif ($totalCount === 0)
                        No monitors configured
                    @elseif ($uncheckedTelemetryCount === $notCheckedCount)
                        {{ $checkedCount }} checked · {{ $notCheckedCount }} not checked
                    @else
                        {{ $checkedCount }} checked · {{ $uncheckedTelemetryCount }} never checked · {{ $notCheckedCount }} status Not checked
                    @endif
                </p>
                <p class="mt-1 hidden text-xs leading-4 text-[var(--sp-text-secondary)]" x-bind:class="{ 'hidden': !refreshingSummary }" aria-hidden="true">
                    Loading latest data…
                </p>
            </div>

            {{-- 2. Operational --}}
            <div class="min-w-0 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] px-4 py-3">
                <p class="text-sm font-medium leading-5 text-[var(--sp-text-secondary)] md:text-base md:leading-6 md:text-[var(--sp-text-primary)]">
                    Operational
                </p>
                <p
                    class="mt-1 text-2xl font-bold leading-8 text-[var(--sp-text-primary)] md:text-[32px] md:leading-10"
                    data-summary-value="operational"
                    x-bind:class="{ 'hidden': refreshingSummary }"
                >
                    @if ($summaryUnavailable)
                        <span aria-label="Unavailable">—</span>
                    @else
                        {{ $operationalCount }}
                    @endif
                </p>
                <p
                    class="mt-1 hidden text-2xl font-bold leading-8 text-[var(--sp-text-primary)] md:text-[32px] md:leading-10"
                    x-bind:class="{ 'hidden': !refreshingSummary }"
                    aria-hidden="true"
                >…</p>
                <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)]" x-bind:class="{ 'hidden': refreshingSummary }">
                    @if ($summaryUnavailable)
                        Summary unavailable
                    @elseif ($operationalCount === 0)
                        No operational monitors
                    @else
                        Latest successful check
                    @endif
                </p>
                <p class="mt-1 hidden text-xs leading-4 text-[var(--sp-text-secondary)]" x-bind:class="{ 'hidden': !refreshingSummary }" aria-hidden="true">
                    Loading latest data…
                </p>
            </div>

            {{-- 3. Down & Degraded --}}
            <div class="min-w-0 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] px-4 py-3">
                <p class="text-sm font-medium leading-5 text-[var(--sp-text-secondary)] md:text-base md:leading-6 md:text-[var(--sp-text-primary)]">
                    Down &amp; Degraded
                </p>
                <p
                    class="mt-1 text-2xl font-bold leading-8 text-[var(--sp-text-primary)] md:text-[32px] md:leading-10"
                    data-summary-value="down_and_degraded"
                    x-bind:class="{ 'hidden': refreshingSummary }"
                >
                    @if ($summaryUnavailable)
                        <span aria-label="Unavailable">—</span>
                    @else
                        {{ $downAndDegradedCount }}
                    @endif
                </p>
                <p
                    class="mt-1 hidden text-2xl font-bold leading-8 text-[var(--sp-text-primary)] md:text-[32px] md:leading-10"
                    x-bind:class="{ 'hidden': !refreshingSummary }"
                    aria-hidden="true"
                >…</p>
                <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)]" x-bind:class="{ 'hidden': refreshingSummary }">
                    @if ($summaryUnavailable)
                        Summary unavailable
                    @elseif ($downAndDegradedCount === 0)
                        None down or degraded
                    @else
                        {{ $summary['degraded'] }} degraded · {{ $summary['down'] }} down · {{ $summary['recovering'] }} recovering
                    @endif
                </p>
                <p class="mt-1 hidden text-xs leading-4 text-[var(--sp-text-secondary)]" x-bind:class="{ 'hidden': !refreshingSummary }" aria-hidden="true">
                    Loading latest data…
                </p>
            </div>

            {{-- 4. Paused --}}
            <div class="min-w-0 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] px-4 py-3">
                <p class="text-sm font-medium leading-5 text-[var(--sp-text-secondary)] md:text-base md:leading-6 md:text-[var(--sp-text-primary)]">
                    Paused
                </p>
                <p
                    class="mt-1 text-2xl font-bold leading-8 text-[var(--sp-text-primary)] md:text-[32px] md:leading-10"
                    data-summary-value="paused"
                    x-bind:class="{ 'hidden': refreshingSummary }"
                >
                    @if ($summaryUnavailable)
                        <span aria-label="Unavailable">—</span>
                    @else
                        {{ $pausedCount }}
                    @endif
                </p>
                <p
                    class="mt-1 hidden text-2xl font-bold leading-8 text-[var(--sp-text-primary)] md:text-[32px] md:leading-10"
                    x-bind:class="{ 'hidden': !refreshingSummary }"
                    aria-hidden="true"
                >…</p>
                <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)]" x-bind:class="{ 'hidden': refreshingSummary }">
                    @if ($summaryUnavailable)
                        Summary unavailable
                    @elseif ($pausedCount === 0)
                        None paused
                    @elseif ($pausedUncheckedCount === 0)
                        Monitoring intentionally stopped
                    @elseif ($pausedUncheckedCount === $pausedCount)
                        Monitoring stopped · no checks recorded
                    @else
                        {{ $pausedCount - $pausedUncheckedCount }} checked · {{ $pausedUncheckedCount }} never checked
                    @endif
                </p>
                <p class="mt-1 hidden text-xs leading-4 text-[var(--sp-text-secondary)]" x-bind:class="{ 'hidden': !refreshingSummary }" aria-hidden="true">
                    Loading latest data…
                </p>
            </div>
        </div>
    </section>

    <section
        class="overflow-hidden rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)]"
        aria-labelledby="monitor-overview-heading"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--sp-border-subtle)] px-4 py-3.5 sm:px-6">
            <h2 id="monitor-overview-heading" class="text-base font-medium leading-6 text-[var(--sp-text-primary)] md:text-xl md:font-semibold md:leading-7">
                Monitor status
            </h2>

            <div class="flex flex-wrap items-center gap-3">
                <span
                    role="status"
                    aria-atomic="true"
                    x-bind:class="{ 'sr-only': !overviewPending }"
                    x-text="overviewPending ? 'Loading monitors…' : overviewStatus"
                    class="text-sm text-[var(--sp-text-secondary)]"
                ></span>
                <button
                    type="button"
                    x-on:click="loadOverview()"
                    x-bind:aria-disabled="overviewPending.toString()"
                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)] aria-disabled:opacity-60"
                >
                    <svg
                        width="20"
                        height="20"
                        viewBox="0 0 20 20"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true"
                        focusable="false"
                        x-bind:class="{ 'motion-safe:animate-spin': overviewPending }"
                    >
                        <path d="M16.6666 6.66667C15.9328 5.39572 14.8002 4.40241 13.4443 3.8408C12.0885 3.27919 10.5852 3.18066 9.16765 3.56049C7.75009 3.94033 6.49748 4.7773 5.60408 5.94159C4.71069 7.10589 4.22644 8.53244 4.22644 10C4.22644 11.4676 4.71069 12.8941 5.60408 14.0584C6.49748 15.2227 7.75009 16.0597 9.16765 16.4395C10.5852 16.8193 12.0885 16.7208 13.4443 16.1592C14.8002 15.5976 15.9328 14.6043 16.6666 13.3333M12.4999 6.66667H16.6666V2.5" stroke="currentColor" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span>Refresh</span>
                </button>
            </div>
        </div>

        @if ($monitors === null)
            <div role="alert" class="p-4 text-sm text-[var(--sp-text-secondary)] sm:p-6">
                Monitor status is temporarily unavailable. Use Refresh to try again.
            </div>
        @elseif ($monitors->isEmpty())
            <div class="p-6 text-sm text-[var(--sp-text-secondary)]">
                @if ($cursor !== '')
                    <p>No monitors on this page.</p>
                    <button
                        type="button"
                        wire:click="showPage"
                        wire:loading.attr="disabled"
                        class="mt-3 inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 text-sm font-medium text-[var(--sp-action-secondary-text)] hover:bg-[var(--sp-action-secondary-hover)]"
                    >
                        Back to first page
                    </button>
                @else
                    <div class="max-w-lg space-y-2">
                        <p class="text-base font-medium leading-6 text-[var(--sp-text-primary)]">No monitors configured yet</p>
                        <p class="text-sm leading-5 text-[var(--sp-text-secondary)]">
                            Add a monitor to see its status here after a scheduled or CLI check completes.
                        </p>
                        <div class="pt-2">
                            <a
                                href="{{ route('monitors.create') }}"
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[var(--sp-radius-control)] border border-[var(--sp-action-primary-border)] bg-[var(--sp-action-primary-bg)] px-4 text-sm font-semibold text-[var(--sp-action-primary-text)] transition-colors hover:bg-[var(--sp-action-primary-hover)]"
                            >
                                Add Monitor
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        @else
            <div
                class="hidden grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,0.55fr)] gap-4 border-b border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)] px-6 py-2.5 text-xs font-semibold leading-4 text-[var(--sp-text-secondary)] md:grid dark:bg-[var(--sp-bg-canvas)]"
                aria-hidden="true"
            >
                <span>Monitor</span>
                <span>Status</span>
                <span>Last check (UTC)</span>
                <span>Latency</span>
            </div>

            <ul role="list" aria-label="Monitors" class="divide-y divide-[var(--sp-border-subtle)]">
                @foreach ($monitors as $monitor)
                    <li
                        wire:key="monitor-overview-{{ $monitor->id }}"
                        class="grid grid-cols-1 items-start gap-x-3 gap-y-1.5 px-4 py-4 min-[360px]:grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,0.55fr)] md:items-center md:gap-4 md:px-6 md:py-3.5"
                    >
                        <div class="min-w-0 min-[360px]:col-start-1 min-[360px]:row-start-1 md:col-start-1 md:row-start-1">
                            <a
                                href="{{ route('monitors.show', $monitor) }}"
                                class="inline-flex min-h-[44px] max-w-full items-center rounded-[var(--sp-radius-xs)] py-1 text-base font-medium leading-6 text-[var(--sp-text-primary)] underline decoration-[var(--sp-border-strong)] underline-offset-4 transition-colors hover:text-[var(--sp-text-link)] hover:decoration-current"
                            >
                                <span class="wrap-anywhere">{{ $monitor->name }}</span>
                            </a>
                            <p class="mt-0.5 wrap-anywhere font-mono text-xs leading-4 text-[var(--sp-text-secondary)]">
                                {{ $monitor->url }}
                            </p>
                        </div>

                        <div class="pt-1 min-[360px]:col-start-2 min-[360px]:row-start-1 min-[360px]:pt-2 md:col-start-2 md:row-start-1 md:pt-0">
                            <span class="sr-only">Status:</span> <x-monitor-status-badge :status="$monitor->status" />
                        </div>

                        <div class="text-xs leading-4 text-[var(--sp-text-secondary)] min-[360px]:col-span-2 md:col-span-1 md:text-sm md:leading-5">
                            <span class="font-medium md:sr-only">Last check (UTC):</span>
                            @if ($monitor->last_checked_at)
                                <time class="font-mono" datetime="{{ $monitor->last_checked_at->utc()->toIso8601String() }}">{{ $monitor->last_checked_at->utc()->format('Y-m-d H:i:s') }}</time>
                            @else
                                No check recorded
                            @endif
                        </div>

                        <div class="text-xs leading-4 text-[var(--sp-text-secondary)] min-[360px]:col-span-2 md:col-span-1 md:text-sm md:leading-5">
                            <span class="font-medium md:sr-only">Latency:</span>
                            @if ($monitor->last_checked_at && $monitor->last_latency_ms !== null)
                                <span class="font-mono">{{ $monitor->last_latency_ms }} ms</span>
                            @else
                                No data
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($monitors->previousCursor() || $monitors->nextCursor())
                <nav aria-label="Monitor pages" class="flex flex-wrap gap-3 border-t border-[var(--sp-border-subtle)] px-4 py-4 sm:px-6">
                    @foreach (['Previous' => $monitors->previousCursor(), 'Next' => $monitors->nextCursor()] as $direction => $pageCursor)
                        <button
                            type="button"
                            data-cursor="{{ $pageCursor?->encode() }}"
                            x-on:click="if ($el.dataset.cursor) loadOverview($el.dataset.cursor)"
                            x-bind:aria-disabled="(overviewPending || !$el.dataset.cursor).toString()"
                            aria-disabled="{{ $pageCursor ? 'false' : 'true' }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)] aria-disabled:cursor-not-allowed aria-disabled:border-[var(--sp-border-subtle)] aria-disabled:bg-[var(--sp-action-disabled-bg)] aria-disabled:text-[var(--sp-action-disabled-text)]"
                        >
                            {{ $direction }} page
                        </button>
                    @endforeach
                </nav>
            @endif
        @endif
    </section>
</div>
