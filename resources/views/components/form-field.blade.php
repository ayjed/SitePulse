@props([
    'for',
    'label',
    'required' => false,
    'hint' => null,
    'hintId' => null,
    'errorKey' => null,
    'errorId' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-1.5']) }}>
    <label for="{{ $for }}" class="text-sm font-medium leading-5 text-[var(--sp-text-primary)]">
        {{ $label }}
        @if ($required)
            <span aria-hidden="true" class="text-[var(--sp-status-error-fg)]">*</span>
        @endif
    </label>

    @if ($hint)
        <p @if ($hintId) id="{{ $hintId }}" @endif class="text-xs leading-4 text-[var(--sp-text-secondary)]">
            {{ $hint }}
        </p>
    @endif

    {{ $slot }}

    @if ($errorKey && $errors->has($errorKey))
        <p @if ($errorId) id="{{ $errorId }}" @endif class="text-xs font-medium leading-4 text-[var(--sp-status-error-fg)]">
            {{ $errors->first($errorKey) }}
        </p>
    @endif
</div>
