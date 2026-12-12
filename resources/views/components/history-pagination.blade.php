@props(['kind', 'action', 'previous', 'next', 'away'])

@if ($previous || $next || $away)
    <nav aria-label="{{ ucfirst($kind) }} history pages" class="flex flex-wrap gap-2 border-t border-[var(--sp-border-subtle)] px-4 py-3 sm:px-6">
        @if ($away && !$previous && !$next)
            <button
                type="button"
                x-on:click="runHistoryAction('{{ $action }}')"
                x-bind:aria-disabled="historyPending.toString()"
                wire:loading.class="opacity-70"
                class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-3 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
            >
                First {{ $kind }} page
            </button>
        @else
            @foreach (['Previous' => $previous, 'Next' => $next] as $direction => $token)
                <button
                    type="button"
                    data-cursor="{{ $token }}"
                    x-on:click="if ($el.dataset.cursor) runHistoryAction('{{ $action }}', $el.dataset.cursor)"
                    x-bind:aria-disabled="(historyPending || !$el.dataset.cursor).toString()"
                    aria-disabled="{{ $token ? 'false' : 'true' }}"
                    wire:loading.class="opacity-70"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-3 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)] aria-disabled:cursor-not-allowed aria-disabled:border-[var(--sp-border-subtle)] aria-disabled:bg-[var(--sp-action-disabled-bg)] aria-disabled:text-[var(--sp-action-disabled-text)]"
                >
                    {{ $direction }} {{ $kind }} page
                </button>
            @endforeach
        @endif
    </nav>
@endif
