<div class="space-y-6" x-data="{
    historyPending: false,
    historyStatus: '',
    async runHistoryAction(action, ...parameters) {
        if (this.historyPending) return;
        this.historyPending = true;
        try {
            await this.$wire[action](...parameters);
        } finally {
            this.historyPending = false;
            this.historyStatus = 'History request finished.';
        }
    },
}">
    @php
        $warningDays = max(1, (int) config('sitepulse.tls_expiry_warning_days', 14));
        $isHttps = str_starts_with(strtolower($monitor->url), 'https://');
        $tlsExpiresAt = $monitor->tls_expires_at !== null
            ? \Carbon\CarbonImmutable::instance($monitor->tls_expires_at)->utc()
            : null;
        $tlsLastCheckedAt = $monitor->tls_last_checked_at !== null
            ? \Carbon\CarbonImmutable::instance($monitor->tls_last_checked_at)->utc()
            : null;
        $tlsState = null;
        if ($isHttps && $tlsExpiresAt !== null) {
            if ($tlsExpiresAt->lessThanOrEqualTo($reference)) {
                $tlsState = ['label' => 'Expired', 'tone' => 'text-[var(--sp-status-error-fg)]'];
            } elseif ($tlsExpiresAt->lessThanOrEqualTo($reference->addDays($warningDays))) {
                $tlsState = ['label' => 'Expiring soon', 'tone' => 'text-[var(--sp-status-warning-fg)]'];
            } else {
                $tlsState = ['label' => 'Valid', 'tone' => 'text-[var(--sp-status-success-fg)]'];
            }
        }
    @endphp

    <section aria-labelledby="main-content" class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] shadow-[var(--sp-shadow-1)]">
        <div class="flex flex-wrap items-start justify-between gap-4 p-4 sm:px-6 sm:py-5">
            <div class="sp-detail-title flex-1 space-y-2.5">
                <h1 id="main-content" tabindex="-1" class="wrap-anywhere text-2xl font-semibold leading-8 tracking-tight text-[var(--sp-text-primary)] md:text-[2rem] md:font-bold md:leading-10">
                    {{ $monitor->name }}
                </h1>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <x-monitor-status-badge :status="$monitor->status" />
                    <p class="text-sm leading-5 text-[var(--sp-text-secondary)]">
                        Last recorded check
                        @if ($monitor->last_checked_at)
                            <time datetime="{{ $monitor->last_checked_at->utc()->toIso8601String() }}" class="font-medium text-[var(--sp-text-primary)] tabular-nums">{{ $monitor->last_checked_at->utc()->format('M j, Y H:i:s') }} UTC</time>
                            @if ($monitor->last_status_code !== null)
                                <span class="font-mono text-xs text-[var(--sp-text-secondary)] tabular-nums">· HTTP {{ $monitor->last_status_code }}</span>
                            @endif
                            @if ($monitor->last_latency_ms !== null)
                                <span class="font-mono text-xs text-[var(--sp-text-secondary)] tabular-nums">· {{ number_format($monitor->last_latency_ms) }} ms</span>
                            @endif
                        @else
                            <span class="font-medium text-[var(--sp-text-primary)]">Never checked yet</span>
                        @endif
                    </p>
                </div>
            </div>

            <x-monitor-actions :monitor="$monitor" context="detail" class="min-w-0 max-w-full" />
        </div>

        <dl aria-label="Monitor configuration" class="grid grid-cols-1 gap-x-6 gap-y-4 rounded-b-[var(--sp-radius-md)] border-t border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)] p-4 text-sm sm:grid-cols-2 sm:px-6 lg:grid-cols-4 dark:bg-[var(--sp-bg-canvas)]/50">
            <div class="col-span-full min-w-0">
                <dt class="text-xs leading-4 text-[var(--sp-text-secondary)]">Target URL</dt>
                <dd class="mt-0.5 wrap-anywhere font-mono text-sm leading-5 text-[var(--sp-text-primary)]">{{ $monitor->url }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs leading-4 text-[var(--sp-text-secondary)]">Check interval</dt>
                <dd class="mt-0.5 font-medium text-[var(--sp-text-primary)]">Every {{ $monitor->check_interval_minutes }} {{ \Illuminate\Support\Str::plural('minute', $monitor->check_interval_minutes) }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs leading-4 text-[var(--sp-text-secondary)]">Request timeout</dt>
                <dd class="mt-0.5 font-medium text-[var(--sp-text-primary)]">{{ $monitor->timeout_seconds }} seconds</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs leading-4 text-[var(--sp-text-secondary)]">Expected status range</dt>
                <dd class="mt-0.5 font-mono font-medium text-[var(--sp-text-primary)]">{{ $monitor->expected_status_code_min }}–{{ $monitor->expected_status_code_max }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs leading-4 text-[var(--sp-text-secondary)]">TLS certificate</dt>
                <dd class="mt-0.5 wrap-anywhere text-[var(--sp-text-primary)]">
                    @if (! $isHttps)
                        <span class="text-[var(--sp-text-secondary)]">Not applicable (HTTP)</span>
                    @elseif ($tlsExpiresAt !== null && $tlsState !== null)
                        <span class="font-medium {{ $tlsState['tone'] }}">{{ $tlsState['label'] }}</span>
                        <span class="block font-mono text-xs leading-4 text-[var(--sp-text-secondary)] tabular-nums">
                            Expires <time datetime="{{ $tlsExpiresAt->toIso8601String() }}">{{ $tlsExpiresAt->format('M j, Y H:i:s') }} UTC</time>
                        </span>
                        @if ($tlsLastCheckedAt !== null)
                            <span class="block text-xs leading-4 text-[var(--sp-text-secondary)] tabular-nums">
                                Verified <time datetime="{{ $tlsLastCheckedAt->toIso8601String() }}">{{ $tlsLastCheckedAt->format('M j, Y H:i:s') }} UTC</time>
                            </span>
                        @endif
                    @else
                        <span class="font-medium text-[var(--sp-text-secondary)]">Not verified yet</span>
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] px-4 py-2.5 shadow-[var(--sp-shadow-1)] sm:px-6">
        <p class="text-sm leading-5 text-[var(--sp-text-secondary)]">
            History cutoff
            <time id="history-reference" class="font-mono font-medium text-[var(--sp-text-primary)] tabular-nums" datetime="{{ $reference->toIso8601String() }}">{{ $reference->format('M j, Y H:i:s') }} UTC</time>
        </p>
        <div class="flex flex-wrap items-center gap-3">
            <span
                role="status"
                aria-atomic="true"
                x-bind:class="{ 'sr-only': !historyPending }"
                x-text="historyPending ? 'Loading history…' : historyStatus"
                class="text-xs font-medium text-[var(--sp-text-secondary)]"
            ></span>
            <button
                type="button"
                x-on:click="runHistoryAction('refreshSnapshot')"
                x-bind:aria-disabled="historyPending.toString()"
                wire:loading.class="opacity-70"
                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
            >
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                    <path d="M16.6667 3.33325V7.49992M16.6667 7.49992H12.5M16.6667 7.49992L13.7026 4.70703C12.7124 3.77647 11.4041 3.25711 10.0442 3.25525C8.68422 3.25338 7.3745 3.76917 6.38181 4.69702C5.38912 5.62487 4.78855 6.89506 4.70316 8.24722C4.61777 9.59939 5.05396 10.9333 5.9225 11.9756M3.33337 16.6666V12.4999M3.33337 12.4999H7.50004M3.33337 12.4999L6.29754 15.2928C7.28771 16.2234 8.59595 16.7427 9.95591 16.7446C11.3159 16.7465 12.6256 16.2307 13.6183 15.3028C14.611 14.375 15.2115 13.1048 15.2969 11.7526C15.3823 10.4004 14.9461 9.06651 14.0776 8.02424" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span>Refresh history</span>
            </button>
        </div>
    </div>

    @if ($history === null)
        <x-feedback-banner variant="warning" role="alert" class="font-medium">
            Monitor history is temporarily unavailable. Use Refresh history to try again.
        </x-feedback-banner>
    @else
        <section aria-labelledby="uptime-heading" class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-4 shadow-[var(--sp-shadow-1)] sm:p-6">
            <h2 id="uptime-heading" class="text-xl font-semibold leading-7 text-[var(--sp-text-primary)]">Observed-check uptime</h2>
            <p class="mt-1 max-w-3xl text-sm leading-5 text-[var(--sp-text-secondary)]">
                Share of completed checks that succeeded. Paused periods without checks and other gaps contribute no samples.
            </p>
            <dl class="mt-4 grid gap-3 sm:grid-cols-3 lg:gap-6">
                @foreach (['24h' => 'Last 24 hours', '7d' => 'Last 7 days', '30d' => 'Last 30 days'] as $window => $label)
                    @php
                        $sample = $history['uptime'][$window];
                        $rate = $sample['percentage'];
                        $display = match (true) {
                            $rate === null => 'No data',
                            $sample['successfulCount'] === $sample['sampleCount'] => '100%',
                            round($rate, 2) >= 100 => '>99.99%',
                            $rate > 0 && round($rate, 2) === 0.0 => '<0.01%',
                            default => rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.').'%',
                        };
                    @endphp
                    <div class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)]/60 p-4 dark:bg-[var(--sp-bg-canvas)]/50">
                        <dt class="text-sm font-medium leading-5 text-[var(--sp-text-primary)]">{{ $label }}</dt>
                        <dd class="mt-1 text-2xl font-bold leading-8 tracking-tight text-[var(--sp-text-primary)] tabular-nums md:text-[32px] md:leading-10">{{ $display }}</dd>
                        <dd class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)] tabular-nums sm:text-sm">{{ number_format($sample['sampleCount']) }} {{ \Illuminate\Support\Str::plural('completed check', $sample['sampleCount']) }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-4 text-xs leading-4 text-[var(--sp-text-secondary)] sm:text-sm">
                Only retained checks are included. History remains with this monitor after a target URL change.
            </p>
        </section>

        <x-monitor-latency-chart :samples="$history['latencies']" />

        <div class="grid gap-6 xl:grid-cols-12">
            <section aria-labelledby="checks-heading" class="flex min-w-0 flex-col rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] shadow-[var(--sp-shadow-1)] xl:col-span-5">
                <div class="px-4 py-4 sm:px-6">
                    <h2 id="checks-heading" class="text-xl font-semibold leading-7 text-[var(--sp-text-primary)]">Check history</h2>
                </div>

                @if ($history['checks']->isEmpty())
                    <div class="border-t border-[var(--sp-border-subtle)] p-4 sm:p-6">
                        <div class="rounded-[var(--sp-radius-md)] border border-dashed border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)]/50 px-4 py-6 text-center dark:bg-[var(--sp-bg-canvas)]/40">
                            <p class="text-sm font-medium text-[var(--sp-text-primary)]">
                                {{ $checkCursor === '' ? 'No recorded checks yet.' : 'No checks on this page.' }}
                            </p>
                            <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)]">
                                Completed check results will appear here.
                            </p>
                        </div>
                    </div>
                @else
                    <p class="border-t border-[var(--sp-border-subtle)] px-4 pt-2.5 text-xs font-medium text-[var(--sp-text-secondary)] sm:hidden">
                        Checks · scroll horizontally →
                    </p>
                    <div role="region" aria-label="Scrollable check results" tabindex="0" class="overflow-x-auto">
                        <table class="w-full min-w-[23rem] table-fixed border-t border-[var(--sp-border-subtle)] text-left text-sm">
                            <caption class="sr-only">Check history</caption>
                            <thead class="border-b border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)] text-xs font-semibold uppercase tracking-wide text-[var(--sp-text-secondary)] dark:bg-[var(--sp-bg-canvas)]">
                                <tr>
                                    <th scope="col" class="w-[36%] py-2.5 pl-4 pr-1 sm:pl-6">Check (UTC)</th>
                                    <th scope="col" class="py-2.5 pr-1">Outcome</th>
                                    <th scope="col" class="w-[16%] py-2.5 pr-1">HTTP</th>
                                    <th scope="col" class="w-[21%] py-2.5 pr-4 sm:pr-6">Latency</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--sp-border-subtle)]">
                                @foreach ($history['checks'] as $check)
                                    <tr wire:key="detail-check-{{ $check->id }}">
                                        <td class="py-3 pl-4 pr-1 font-mono text-xs leading-4 text-[var(--sp-text-primary)] tabular-nums sm:pl-6">
                                            <time datetime="{{ $check->checked_at->utc()->toIso8601String() }}">
                                                <span class="wrap-anywhere">{{ $check->checked_at->utc()->format('M j, Y') }}</span>
                                                <span class="wrap-anywhere">{{ $check->checked_at->utc()->format('H:i:s') }}</span>
                                            </time>
                                        </td>
                                        <td class="py-3 pr-1 text-xs font-medium leading-4 {{ $check->status === \App\Enums\CheckResultStatus::SUCCESS ? 'text-[var(--sp-status-success-fg)]' : 'text-[var(--sp-status-error-fg)]' }}">
                                            {{ $check->status->label() }}
                                        </td>
                                        <td class="py-3 pr-1 font-mono text-xs leading-4 text-[var(--sp-text-primary)] tabular-nums">
                                            {{ $check->status_code ?? '—' }}
                                        </td>
                                        <td class="py-3 pr-4 font-mono text-xs leading-4 text-[var(--sp-text-primary)] tabular-nums sm:pr-6">
                                            {{ $check->latency_ms !== null ? number_format($check->latency_ms).' ms' : 'No data' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <x-history-pagination kind="check" action="showChecks" :previous="$history['checkPrevious']" :next="$history['checkNext']" :away="$checkCursor !== ''" />
            </section>

            <section aria-labelledby="incidents-heading" class="flex min-w-0 flex-col rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] shadow-[var(--sp-shadow-1)] xl:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
                    <h2 id="incidents-heading" class="text-xl font-semibold leading-7 text-[var(--sp-text-primary)]">Incident history</h2>
                    <label class="flex flex-wrap items-center gap-2 text-sm font-medium text-[var(--sp-text-primary)]" for="incident-filter">
                        <span>Status</span>
                        <select
                            id="incident-filter"
                            x-on:change="runHistoryAction('filterIncidents', $el.value).finally(() => { $el.value = $wire.incidentFilter })"
                            x-bind:aria-disabled="historyPending.toString()"
                            wire:loading.class="opacity-70"
                            class="min-h-[44px] rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-bg-surface)] px-3 text-sm font-normal text-[var(--sp-text-primary)] dark:bg-[var(--sp-bg-canvas)]"
                        >
                            @foreach (['all' => 'All incidents', 'open' => 'Open', 'resolved' => 'Resolved'] as $value => $label)
                                <option value="{{ $value }}" @selected($incidentFilter === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <p class="px-4 pb-4 text-xs leading-4 text-[var(--sp-text-secondary)] sm:px-6 sm:text-sm sm:leading-5">
                    The cutoff applies to incident start times. Status and resolution show the latest saved record.
                </p>

                @if ($history['incidents']->isEmpty())
                    <div class="border-t border-[var(--sp-border-subtle)] p-4 sm:p-6">
                        <div class="rounded-[var(--sp-radius-md)] border border-dashed border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)]/50 px-4 py-6 text-center dark:bg-[var(--sp-bg-canvas)]/40">
                            <p class="text-sm font-medium text-[var(--sp-text-primary)]">
                                {{ $incidentCursor === '' ? 'No incidents match this filter.' : 'No incidents on this page.' }}
                            </p>
                            <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)]">
                                Try another filter or refresh history to view updated records.
                            </p>
                        </div>
                    </div>
                @else
                    <p class="border-t border-[var(--sp-border-subtle)] px-4 pt-2.5 text-xs font-medium text-[var(--sp-text-secondary)] sm:hidden">
                        Incidents · scroll horizontally →
                    </p>
                    <div role="region" aria-label="Scrollable incident history" tabindex="0" class="overflow-x-auto">
                        <table class="w-full min-w-[38rem] table-fixed border-t border-[var(--sp-border-subtle)] text-left text-sm">
                            <caption class="sr-only">Incident history</caption>
                            <thead class="border-b border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)] text-xs font-semibold uppercase tracking-wide text-[var(--sp-text-secondary)] dark:bg-[var(--sp-bg-canvas)]">
                                <tr>
                                    <th scope="col" class="w-[16%] px-3 py-2.5 sm:pl-6">Status</th>
                                    <th scope="col" class="px-3 py-2.5">Cause</th>
                                    <th scope="col" class="w-[18%] px-3 py-2.5">Started (UTC)</th>
                                    <th scope="col" class="w-[22%] px-3 py-2.5">Resolved (UTC)</th>
                                    <th scope="col" class="w-[18%] px-3 py-2.5 sm:pr-6">Duration</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--sp-border-subtle)]">
                                @foreach ($history['incidents'] as $incident)
                                    @php
                                        $isOpen = $incident->status === \App\Enums\IncidentStatus::OPEN;
                                        $seconds = $isOpen ? max(0, $reference->getTimestamp() - $incident->started_at->getTimestamp()) : $incident->duration_seconds;
                                        $duration = match ($seconds) {
                                            null => 'Not recorded',
                                            0 => '0 s',
                                            default => \Carbon\CarbonInterval::seconds($seconds)->cascade()->forHumans(['short' => true]),
                                        };
                                    @endphp
                                    <tr wire:key="detail-incident-{{ $incident->id }}">
                                        <td class="px-3 py-3 align-top sm:pl-6">
                                            <span class="inline-flex items-center rounded-[var(--sp-radius-full)] border px-2.5 py-0.5 text-xs font-medium {{ $isOpen ? 'border-[var(--sp-status-error-border)] bg-[var(--sp-status-error-bg)] text-[var(--sp-status-error-fg)]' : 'border-[var(--sp-status-neutral-border)] bg-[var(--sp-status-neutral-bg)] text-[var(--sp-status-neutral-fg)]' }}">
                                                {{ $incident->status->label() }}
                                            </span>
                                        </td>
                                        <td class="wrap-anywhere px-3 py-3 align-top text-xs leading-4 text-[var(--sp-text-primary)]">
                                            {{ $incident->root_cause ?: 'Cause not recorded' }}
                                        </td>
                                        <td class="wrap-anywhere px-3 py-3 align-top font-mono text-xs leading-4 text-[var(--sp-text-primary)] tabular-nums">
                                            <time datetime="{{ $incident->started_at->utc()->toIso8601String() }}">{{ $incident->started_at->utc()->format('M j, Y H:i:s') }}</time>
                                        </td>
                                        <td class="wrap-anywhere px-3 py-3 align-top font-mono text-xs leading-4 text-[var(--sp-text-primary)] tabular-nums">
                                            @if ($incident->resolved_at)
                                                <time datetime="{{ $incident->resolved_at->utc()->toIso8601String() }}">{{ $incident->resolved_at->utc()->format('M j, Y H:i:s') }}</time>
                                                @if ($incident->resolved_at->greaterThan($reference))
                                                    <span class="mt-0.5 block font-sans text-xs text-[var(--sp-text-secondary)]">Resolved after the cutoff</span>
                                                @endif
                                            @else
                                                <span class="font-sans text-xs text-[var(--sp-text-secondary)]">{{ $isOpen ? 'Still open' : 'Not recorded' }}</span>
                                            @endif
                                        </td>
                                        <td class="wrap-anywhere px-3 py-3 align-top text-xs leading-4 text-[var(--sp-text-primary)] sm:pr-6">
                                            <span class="block text-xs text-[var(--sp-text-secondary)]">{{ $isOpen ? 'Ongoing duration' : 'Recorded duration' }}</span>
                                            <span class="font-mono tabular-nums">{{ $duration }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <x-history-pagination kind="incident" action="showIncidents" :previous="$history['incidentPrevious']" :next="$history['incidentNext']" :away="$incidentCursor !== ''" />
            </section>
        </div>
    @endif
</div>
