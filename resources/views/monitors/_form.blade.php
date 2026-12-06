@php
    $isEdit = $monitor->exists;
    $oldString = static function (string $key, string $fallback): string {
        $old = old($key);

        return is_scalar($old) ? (string) $old : $fallback;
    };

    $nameValue = $oldString('name', (string) ($monitor->name ?? ''));
    $urlValue = $oldString('url', (string) ($monitor->url ?? ''));
    $intervalValue = $oldString('check_interval_minutes', (string) ($monitor->check_interval_minutes ?? 5));
    $timeoutValue = $oldString('timeout_seconds', (string) ($monitor->timeout_seconds ?? 10));
    $minStatusValue = $oldString('expected_status_code_min', (string) ($monitor->expected_status_code_min ?? 200));
    $maxStatusValue = $oldString('expected_status_code_max', (string) ($monitor->expected_status_code_max ?? 299));
    $activeDefault = $isEdit ? (bool) $monitor->is_active : true;
    $activeValue = old('is_active') !== null
        ? in_array(old('is_active'), ['1', 1, true, 'true', 'on'], true)
        : $activeDefault;

    $inputBaseClass = 'min-h-[48px] w-full rounded-[var(--sp-radius-control)] border bg-[var(--sp-bg-surface)] px-3.5 py-2.5 text-base text-[var(--sp-text-primary)] placeholder:text-[var(--sp-text-placeholder)] dark:bg-[var(--sp-bg-canvas)]';
    $borderFor = static fn (string $field): string => $errors->has($field)
        ? 'border-[var(--sp-status-error-border)]'
        : 'border-[var(--sp-border-strong)]';
@endphp

@if ($errors->any())
    <x-feedback-banner id="monitor-form-errors" tabindex="-1" data-focus-error variant="error" role="alert" aria-live="assertive" class="mb-6">
        <p class="font-semibold">Please correct the highlighted configuration errors:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-feedback-banner>
@endif

<div class="space-y-5">
    <x-form-field
        for="name"
        label="Monitor Name"
        :required="true"
        error-key="name"
        error-id="name-error"
    >
        <input
            id="name"
            name="name"
            type="text"
            maxlength="120"
            value="{{ $nameValue }}"
            placeholder="e.g. Customer Portal"
            required
            @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
            class="{{ $inputBaseClass }} {{ $borderFor('name') }}"
        >
    </x-form-field>

    <x-form-field
        for="url"
        label="Target URL"
        :required="true"
        hint="Must be lowercase http:// or https:// without credentials on ports 80, 443, 8080, or 8443. Private/internal destinations are blocked."
        hint-id="url-hint"
        error-key="url"
        error-id="url-error"
    >
        <input
            id="url"
            name="url"
            type="url"
            maxlength="2048"
            value="{{ $urlValue }}"
            placeholder="https://example.com/health"
            spellcheck="false"
            required
            @if ($errors->has('url')) aria-invalid="true" @endif
            aria-describedby="url-hint{{ $errors->has('url') ? ' url-error' : '' }}"
            class="{{ $inputBaseClass }} {{ $borderFor('url') }} font-mono text-sm sm:text-base"
        >
    </x-form-field>

    <div class="grid gap-5 sm:grid-cols-2">
        <x-form-field
            for="check_interval_minutes"
            label="Check Interval (minutes)"
            :required="true"
            error-key="check_interval_minutes"
            error-id="interval-error"
        >
            <select
                id="check_interval_minutes"
                name="check_interval_minutes"
                required
                @if ($errors->has('check_interval_minutes')) aria-invalid="true" aria-describedby="interval-error" @endif
                class="{{ $inputBaseClass }} {{ $borderFor('check_interval_minutes') }}"
            >
                @foreach ($allowedIntervals as $minutes)
                    <option value="{{ $minutes }}" @selected($intervalValue === (string) $minutes)>
                        Every {{ $minutes }} {{ $minutes === 1 ? 'minute' : 'minutes' }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field
            for="timeout_seconds"
            label="Timeout (seconds, 2–15)"
            :required="true"
            error-key="timeout_seconds"
            error-id="timeout-error"
        >
            <input
                id="timeout_seconds"
                name="timeout_seconds"
                type="number"
                min="2"
                max="15"
                value="{{ $timeoutValue }}"
                required
                @if ($errors->has('timeout_seconds')) aria-invalid="true" aria-describedby="timeout-error" @endif
                class="{{ $inputBaseClass }} {{ $borderFor('timeout_seconds') }} font-mono"
            >
        </x-form-field>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <x-form-field
            for="expected_status_code_min"
            label="Expected Status Code Min"
            :required="true"
            error-key="expected_status_code_min"
            error-id="min-status-error"
        >
            <input
                id="expected_status_code_min"
                name="expected_status_code_min"
                type="number"
                min="100"
                max="599"
                value="{{ $minStatusValue }}"
                required
                @if ($errors->has('expected_status_code_min')) aria-invalid="true" aria-describedby="min-status-error" @endif
                class="{{ $inputBaseClass }} {{ $borderFor('expected_status_code_min') }} font-mono"
            >
        </x-form-field>

        <x-form-field
            for="expected_status_code_max"
            label="Expected Status Code Max"
            :required="true"
            error-key="expected_status_code_max"
            error-id="max-status-error"
        >
            <input
                id="expected_status_code_max"
                name="expected_status_code_max"
                type="number"
                min="100"
                max="599"
                value="{{ $maxStatusValue }}"
                required
                @if ($errors->has('expected_status_code_max')) aria-invalid="true" aria-describedby="max-status-error" @endif
                class="{{ $inputBaseClass }} {{ $borderFor('expected_status_code_max') }} font-mono"
            >
        </x-form-field>
    </div>

    <div class="flex min-h-[44px] items-start gap-3 pt-1">
        <input type="hidden" name="is_active" value="0">
        <input
            id="is_active"
            name="is_active"
            type="checkbox"
            value="1"
            @checked($activeValue)
            class="mt-0.5 h-5 w-5 shrink-0 rounded-[var(--sp-radius-sm)] border border-[var(--sp-border-strong)] accent-[var(--sp-brand-emerald-700)] dark:accent-[var(--sp-brand-emerald-400)]"
        >
        <div class="text-sm leading-5">
            <label for="is_active" class="font-medium text-[var(--sp-text-primary)]">
                Monitor is active (eligible for future scheduled checks)
            </label>
            <p class="mt-0.5 text-xs leading-4 text-[var(--sp-text-secondary)]">
                Uncheck to save in a paused state without scheduling outbound probes.
            </p>
        </div>
    </div>
</div>
