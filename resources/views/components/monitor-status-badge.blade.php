@props(['status'])

@php
    $label = match ($status) {
        \App\Enums\MonitorStatus::UNKNOWN => 'Not checked',
        \App\Enums\MonitorStatus::OPERATIONAL => 'Operational',
        \App\Enums\MonitorStatus::PENDING_DOWN => 'Degraded',
        \App\Enums\MonitorStatus::DOWN => 'Down',
        \App\Enums\MonitorStatus::PENDING_RECOVERY => 'Down · recovering',
        \App\Enums\MonitorStatus::PAUSED => 'Paused',
    };

    $dotColor = match ($status) {
        \App\Enums\MonitorStatus::OPERATIONAL => 'var(--sp-badge-dot-operational)',
        \App\Enums\MonitorStatus::PENDING_DOWN => 'var(--sp-badge-dot-degraded)',
        \App\Enums\MonitorStatus::DOWN => 'var(--sp-badge-dot-down)',
        \App\Enums\MonitorStatus::PENDING_RECOVERY => 'var(--sp-badge-dot-recovering)',
        default => null,
    };
@endphp

<span data-status-badge="{{ $status->value }}" class="{{ $status->badgeClasses() }}">
    <svg width="8" height="8" viewBox="0 0 8 8" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" class="sp-status-badge__icon">
        @if ($status === \App\Enums\MonitorStatus::PAUSED)
            <rect x="1" width="2" height="8" rx="0.75" fill="var(--sp-text-muted)" />
            <rect x="5" width="2" height="8" rx="0.75" fill="var(--sp-text-muted)" />
        @elseif ($status === \App\Enums\MonitorStatus::UNKNOWN)
            <circle cx="4" cy="4" r="3.25" stroke="var(--sp-text-muted)" stroke-width="1.5" />
        @else
            <circle cx="4" cy="4" r="3.5" fill="{{ $dotColor }}" class="sp-status-badge__dot" />
        @endif
    </svg>
    <span>{{ $label }}</span>
</span>
