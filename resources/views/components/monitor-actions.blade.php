@props([
    'monitor',
    'context' => 'index',
    'idPrefix' => 'desktop',
])

@php
    $isDetail = $context === 'detail';
    $warningId = $isDetail
        ? 'monitor-delete-warning'
        : "delete-{$idPrefix}-monitor-{$monitor->id}-warning";
    $pauseLabel = $isDetail ? 'Pause Monitor' : 'Pause';
    $resumeLabel = $isDetail ? 'Resume Monitor' : 'Resume';
    $deleteLabel = $isDetail ? 'Delete Monitor' : 'Delete';
    $cancelDeleteLabel = $isDetail ? 'Cancel deletion' : 'Cancel';
    $confirmDeleteLabel = $isDetail ? 'Permanently delete monitor' : 'Confirm delete';
    $warningText = $isDetail
        ? "Permanently delete {$monitor->name} and its check and incident history."
        : "Permanently delete {$monitor->name} ({$monitor->url}). This action cannot be undone.";
@endphp

<div {{ $attributes->merge(['class' => 'flex min-w-0 max-w-full flex-wrap items-center gap-2']) }}>
    @unless ($isDetail)
        <a
            href="{{ route('monitors.show', $monitor) }}"
            aria-label="View {{ $monitor->name }}"
            class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-3 text-xs font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
        >
            View
        </a>
    @endunless

    <a
        href="{{ route('monitors.edit', $monitor) }}"
        @unless ($isDetail) aria-label="Edit {{ $monitor->name }}" @endunless
        class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] {{ $isDetail ? 'px-4 text-sm' : 'px-3 text-xs' }} font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
    >
        Edit
    </a>

    @if ($monitor->isPaused())
        <form method="POST" action="{{ route('monitors.resume', $monitor) }}">
            @csrf
            <button
                type="submit"
                @unless ($isDetail) aria-label="Resume {{ $monitor->name }}" @endunless
                class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border {{ $isDetail ? 'border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 text-sm text-[var(--sp-action-secondary-text)] hover:bg-[var(--sp-action-secondary-hover)] active:bg-[var(--sp-action-secondary-active)]' : 'border-[var(--sp-status-success-border)] bg-[var(--sp-status-success-bg)] px-3 text-xs text-[var(--sp-status-success-fg)] hover:bg-[var(--sp-status-success-hover)] active:bg-[var(--sp-status-success-active)]' }} font-medium transition-colors"
            >
                {{ $resumeLabel }}
            </button>
        </form>
    @else
        <form method="POST" action="{{ route('monitors.pause', $monitor) }}">
            @csrf
            <button
                type="submit"
                @unless ($isDetail) aria-label="Pause {{ $monitor->name }}" @endunless
                class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border {{ $isDetail ? 'border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 text-sm text-[var(--sp-action-secondary-text)] hover:bg-[var(--sp-action-secondary-hover)] active:bg-[var(--sp-action-secondary-active)]' : 'border-[var(--sp-status-warning-border)] bg-[var(--sp-status-warning-bg)] px-3 text-xs text-[var(--sp-status-warning-fg)] hover:bg-[var(--sp-status-warning-hover)] active:bg-[var(--sp-status-warning-active)]' }} font-medium transition-colors"
            >
                {{ $pauseLabel }}
            </button>
        </form>
    @endif

    <details class="group min-w-0 max-w-full open:basis-full sm:open:basis-auto">
        <summary
            @unless ($isDetail) aria-label="Delete {{ $monitor->name }}" @endunless
            class="inline-flex min-h-[44px] max-w-full cursor-pointer list-none items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-status-error-border)] bg-[var(--sp-action-secondary-bg)] px-3 text-center {{ $isDetail ? 'px-4 text-sm' : 'text-xs' }} font-medium text-[var(--sp-status-error-fg)] transition-colors hover:bg-[var(--sp-status-error-bg)]"
        >
            <span class="group-open:hidden">{{ $deleteLabel }}</span>
            <span class="hidden group-open:inline">{{ $cancelDeleteLabel }}</span>
        </summary>

        <div class="sp-delete-popover mt-2 w-full rounded-[var(--sp-radius-control)] border border-[var(--sp-status-error-border)] bg-[var(--sp-status-error-bg)] p-3 text-left">
            @unless ($isDetail)
                <p class="text-xs font-semibold text-[var(--sp-status-error-fg)]">
                    Delete this monitor?
                </p>
            @endunless
            <p id="{{ $warningId }}" class="{{ $isDetail ? 'text-sm leading-5' : 'mt-1 text-xs leading-4' }} wrap-anywhere text-[var(--sp-text-primary)]">
                {{ $warningText }}
            </p>
            <form
                method="POST"
                action="{{ route('monitors.destroy', $monitor) }}"
                class="mt-2.5 max-w-full"
                x-data="{ deletionPending: false }"
                x-on:submit="if (deletionPending) { $event.preventDefault() } else { deletionPending = true }"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    aria-describedby="{{ $warningId }}"
                    x-bind:disabled="deletionPending"
                    class="inline-flex min-h-[44px] max-w-full wrap-anywhere items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-action-danger-border)] bg-[var(--sp-action-danger-bg)] px-3 py-1.5 text-center {{ $isDetail ? 'text-sm' : 'text-xs' }} font-semibold text-[var(--sp-action-danger-text)] transition-colors hover:bg-[var(--sp-action-danger-hover)] active:bg-[var(--sp-action-danger-active)] disabled:opacity-60 forced-colors:border-[ButtonText]"
                >
                    {{ $confirmDeleteLabel }}
                </button>
            </form>
        </div>
    </details>
</div>
