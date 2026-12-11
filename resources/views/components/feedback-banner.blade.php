@props([
    'variant' => 'success',
])

@php
    $variantClasses = match ($variant) {
        'error' => 'border-[var(--sp-status-error-border)] bg-[var(--sp-status-error-bg)] text-[var(--sp-status-error-fg)]',
        'warning' => 'border-[var(--sp-status-warning-border)] bg-[var(--sp-status-warning-bg)] text-[var(--sp-status-warning-fg)]',
        default => 'border-[var(--sp-status-success-border)] bg-[var(--sp-status-success-bg)] text-[var(--sp-status-success-fg)]',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-[var(--sp-radius-control)] border px-4 py-3 text-sm {$variantClasses}"]) }}>
    {{ $slot }}
</div>
