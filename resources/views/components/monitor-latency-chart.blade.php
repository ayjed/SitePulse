@props(['samples'])

@php($chart = \App\Support\Dashboard\LatencyChart::from($samples))

<section aria-labelledby="latency-heading" class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-4 shadow-[var(--sp-shadow-1)] sm:p-6">
    <h2 id="latency-heading" class="text-xl font-semibold leading-7 text-[var(--sp-text-primary)]">Recent latency</h2>

    @if ($chart['samples']->isEmpty())
        <div class="mt-4 rounded-[var(--sp-radius-md)] border border-dashed border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)]/50 px-4 py-8 text-center dark:bg-[var(--sp-bg-canvas)]/40">
            <p class="text-sm font-medium text-[var(--sp-text-primary)]">No check samples yet.</p>
            <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)]">Completed checks will appear here.</p>
        </div>
    @else
        <figure class="mt-2" aria-labelledby="latency-heading latency-range" aria-describedby="latency-summary">
            <figcaption class="space-y-1 text-sm leading-5 text-[var(--sp-text-secondary)]">
                <p id="latency-summary">
                    {{ count($chart['points']) }} of {{ $chart['samples']->count() }} recorded checks reported latency.
                    @if ($chart['lowest'] !== null)
                        Measured range {{ number_format($chart['lowest']) }}–{{ number_format($chart['highest']) }} ms.
                    @else
                        No latency measurements in this range.
                    @endif
                </p>
                <p id="latency-range" class="font-mono text-xs leading-4 tabular-nums">
                    <time datetime="{{ $chart['samples']->first()->checked_at->utc()->toIso8601String() }}">{{ $chart['samples']->first()->checked_at->utc()->format('M j, Y H:i:s') }}</time>
                    @unless ($chart['samples']->first()->checked_at->equalTo($chart['samples']->last()->checked_at))
                        <span>to</span> <time datetime="{{ $chart['samples']->last()->checked_at->utc()->toIso8601String() }}">{{ $chart['samples']->last()->checked_at->utc()->format('M j, Y H:i:s') }}</time>
                    @endunless
                    UTC
                </p>
                @if ($chart['missingCount'] > 0 && $chart['points'] !== [])
                    <p class="text-xs font-medium leading-4 text-[var(--sp-status-error-fg)]">
                        {{ $chart['missingCount'] }} {{ \Illuminate\Support\Str::plural('check', $chart['missingCount']) }} missing latency — gaps indicate omitted checks, never zero.
                    </p>
                @endif
            </figcaption>

            @if ($chart['points'] !== [])
                <div class="mt-4 min-w-0 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)]/40 p-4 dark:bg-[var(--sp-bg-canvas)]">
                    <p class="text-sm font-medium leading-5 text-[var(--sp-text-primary)]" aria-hidden="true">
                        Response latency
                    </p>
                    <div class="mt-3 min-w-0 overflow-x-auto" aria-hidden="true">
                        <div class="flex min-w-0 gap-2 sm:gap-3">
                            <div class="flex h-36 shrink-0 flex-col justify-between py-1 text-right font-mono text-xs text-[var(--sp-text-secondary)] tabular-nums sm:h-48">
                                <span>{{ number_format($chart['maximum']) }} ms</span>
                                <span>{{ number_format($chart['maximum'] / 2) }} ms</span>
                                <span>0 ms</span>
                            </div>
                            <div class="min-w-[8rem] flex-1">
                                <svg data-latency-plot viewBox="0 0 720 160" preserveAspectRatio="none" class="h-36 w-full overflow-visible rounded-[var(--sp-radius-sm)] bg-[var(--sp-bg-surface)] sm:h-48 dark:bg-[var(--sp-bg-surface)]/40">
                                    <path d="M 8 8 H 712 M 8 80 H 712 M 8 152 H 712" fill="none" class="stroke-[var(--sp-border-subtle)]" stroke-dasharray="4 4" vector-effect="non-scaling-stroke" />
                                    @foreach ($chart['segments'] as $segment)
                                        <path d="{{ $segment }}" fill="none" class="stroke-[var(--sp-chart-latency)]" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                                    @endforeach
                                    @foreach ($chart['points'] as $point)
                                        <path d="M {{ $point['x'] }} {{ $point['y'] }} h 0" class="stroke-[var(--sp-chart-latency)]" stroke-width="7" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                                    @endforeach
                                </svg>
                                @php($hasZeroTimeSpan = $chart['samples']->first()->checked_at->equalTo($chart['samples']->last()->checked_at))
                                <div
                                    data-latency-axis
                                    class="mt-2 flex flex-wrap items-center {{ $hasZeroTimeSpan ? 'justify-center' : 'justify-between gap-x-3 gap-y-1' }} font-mono text-xs leading-4 text-[var(--sp-text-secondary)] tabular-nums"
                                >
                                    @if ($hasZeroTimeSpan)
                                        <span>{{ $chart['samples']->first()->checked_at->utc()->format('H:i:s') }} UTC</span>
                                    @else
                                        <span>{{ $chart['samples']->first()->checked_at->utc()->format('H:i:s') }}</span>
                                        <span>{{ $chart['samples']->last()->checked_at->utc()->format('H:i:s') }} UTC</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="mt-2 text-xs leading-4 text-[var(--sp-text-secondary)]" aria-hidden="true">
                        Units: milliseconds · timestamps: UTC · linear connection pauses across missing samples.
                    </p>
                </div>
            @else
                <div class="mt-4 rounded-[var(--sp-radius-md)] border border-dashed border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)]/50 px-4 py-6 text-center dark:bg-[var(--sp-bg-canvas)]/40">
                    <p class="text-sm font-medium text-[var(--sp-text-primary)]">No latency data available</p>
                    <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)]">Recorded checks in this range have omitted or unavailable latency values.</p>
                </div>
            @endif
        </figure>

        <details wire:key="latency-sample-table" class="group mt-4 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)]">
            <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-2 rounded-[var(--sp-radius-md)] px-4 py-3 text-sm font-medium text-[var(--sp-text-primary)] transition-colors hover:bg-[var(--sp-bg-hover)]">
                <span>Latency data table</span>
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" class="shrink-0 text-[var(--sp-text-secondary)] transition-transform group-open:rotate-180" aria-hidden="true" focusable="false">
                    <path d="M4 6L8 10L12 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </summary>

            <p class="border-t border-[var(--sp-border-subtle)] px-3 pt-2.5 text-xs font-medium text-[var(--sp-text-secondary)] sm:hidden">
                Latency data · scroll horizontally →
            </p>

            <div role="region" aria-label="Scrollable latency samples" tabindex="0" class="overflow-x-auto">
                <table class="w-full min-w-[14rem] border-t border-[var(--sp-border-subtle)] text-left text-sm">
                    <caption class="sr-only">Latency samples in chronological order</caption>
                    <thead class="border-b border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)] text-xs font-semibold uppercase tracking-wide text-[var(--sp-text-secondary)] dark:bg-[var(--sp-bg-canvas)]">
                        <tr>
                            <th scope="col" class="px-3 py-2">Check (UTC)</th>
                            <th scope="col" class="px-3 py-2">Latency</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--sp-border-subtle)]">
                        @foreach ($chart['samples'] as $sample)
                            <tr wire:key="latency-sample-{{ $sample->id }}">
                                <td class="px-3 py-2.5 font-mono text-xs leading-4 text-[var(--sp-text-primary)] tabular-nums">
                                    <time datetime="{{ $sample->checked_at->utc()->toIso8601String() }}">{{ $sample->checked_at->utc()->format('M j, Y H:i:s') }}</time>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-xs leading-4 text-[var(--sp-text-primary)] tabular-nums">
                                    {{ $sample->latency_ms !== null ? number_format($sample->latency_ms).' ms' : 'No data' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</section>
