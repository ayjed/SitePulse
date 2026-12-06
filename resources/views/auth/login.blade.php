@extends('layouts.app')

@section('title', 'Owner Sign In | '.config('app.name', 'SitePulse'))

@section('body')
    <div class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10 sm:px-6 sm:py-12">
        <header class="mb-6">
            <p>
                <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] transition-opacity hover:opacity-90">
                    <x-sitepulse-logo variant="horizontal" size="sm" :label="config('app.name', 'SitePulse')" />
                </a>
            </p>
        </header>

        <main class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-6 shadow-[var(--sp-shadow-1)] sm:p-8">
            <h1 id="main-content" tabindex="-1" class="text-2xl font-semibold leading-8 tracking-tight text-[var(--sp-text-primary)]">
                Owner Sign In
            </h1>
            <p class="mt-2 text-sm leading-5 text-[var(--sp-text-secondary)]">
                Sign in with your administrator credentials to manage SitePulse.
            </p>

            @if (session('status'))
                <x-feedback-banner variant="success" role="status" aria-live="polite" class="mt-6 font-medium">
                    {{ session('status') }}
                </x-feedback-banner>
            @endif

            @php
                $authErrorMessage = $throttleMessage ?? ($errors->first('email') ?: $errors->first('password'));
                $inputBorderClass = $authErrorMessage
                    ? 'border-[var(--sp-status-error-border)]'
                    : 'border-[var(--sp-border-strong)]';
            @endphp

            @if ($authErrorMessage)
                <x-feedback-banner id="login-error" tabindex="-1" data-focus-error variant="error" role="alert" aria-live="assertive" class="mt-6 font-medium">
                    {{ $authErrorMessage }}
                </x-feedback-banner>
            @endif

            <form method="POST" action="{{ route('login.store') }}" aria-labelledby="main-content" class="mt-6 space-y-5">
                @csrf

                <x-form-field for="email" label="Email address" :required="true">
                    @php
                        $oldEmail = old('email');
                        $emailValue = is_string($oldEmail) ? $oldEmail : ($prefilledEmail ?? '');
                    @endphp
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ $emailValue }}"
                        autocomplete="username"
                        spellcheck="false"
                        autocapitalize="none"
                        autocorrect="off"
                        enterkeyhint="next"
                        required
                        @if ($authErrorMessage)
                            aria-invalid="true"
                            aria-describedby="login-error"
                        @endif
                        class="min-h-[48px] w-full rounded-[var(--sp-radius-control)] border {{ $inputBorderClass }} bg-[var(--sp-bg-surface)] px-3.5 py-2.5 text-base text-[var(--sp-text-primary)] placeholder:text-[var(--sp-text-placeholder)] dark:bg-[var(--sp-bg-canvas)]"
                    >
                </x-form-field>

                <x-form-field
                    for="password"
                    label="Password"
                    :required="true"
                    hint="Enter the owner password created via CLI setup."
                    hint-id="password-hint"
                >
                    <div class="flex flex-wrap gap-2">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            enterkeyhint="done"
                            required
                            @if ($authErrorMessage)
                                aria-invalid="true"
                            @endif
                            aria-describedby="password-hint{{ $authErrorMessage ? ' login-error' : '' }}"
                            class="min-h-[48px] min-w-0 flex-1 rounded-[var(--sp-radius-control)] border {{ $inputBorderClass }} bg-[var(--sp-bg-surface)] px-3.5 py-2.5 text-base text-[var(--sp-text-primary)] placeholder:text-[var(--sp-text-placeholder)] dark:bg-[var(--sp-bg-canvas)]"
                        >
                        <button
                            type="button"
                            data-password-toggle="password"
                            aria-controls="password"
                            aria-label="Show password"
                            class="min-h-[48px] min-w-[64px] rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-bg-subtle)] px-3 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-bg-hover)]"
                        >
                            Show
                        </button>
                    </div>
                </x-form-field>

                <button
                    type="submit"
                    class="min-h-[48px] w-full rounded-[var(--sp-radius-control)] border border-[var(--sp-action-primary-border)] bg-[var(--sp-action-primary-bg)] px-4 py-2.5 text-base font-medium text-[var(--sp-action-primary-text)] transition-colors hover:bg-[var(--sp-action-primary-hover)] active:bg-[var(--sp-action-primary-active)]"
                >
                    Sign In
                </button>
            </form>
        </main>

        <footer class="mt-6 text-xs leading-4 text-[var(--sp-text-secondary)]">
            <p>Single-owner instance. Access is restricted to the site administrator.</p>
        </footer>
    </div>
@endsection
