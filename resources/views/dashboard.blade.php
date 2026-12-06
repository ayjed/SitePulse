@extends('layouts.app')

@section('title', 'Dashboard | '.config('app.name', 'SitePulse'))

@section('body')
    @include('partials.owner-header', ['owner' => $owner])

    <main class="mx-auto max-w-[1280px] px-4 py-6 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <h1 id="main-content" tabindex="-1" class="text-2xl font-semibold leading-8 tracking-tight text-[var(--sp-text-primary)] md:text-[32px] md:font-bold md:leading-10">
                    Dashboard
                </h1>
                <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)] md:text-sm md:leading-5">
                    Overview of your website monitors and their current status.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('monitors.index') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
                >
                    Manage Monitors
                </a>
                <a
                    href="{{ route('monitors.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[var(--sp-radius-control)] border border-[var(--sp-action-primary-border)] bg-[var(--sp-action-primary-bg)] px-4 text-sm font-semibold text-[var(--sp-action-primary-text)] transition-colors hover:bg-[var(--sp-action-primary-hover)] active:bg-[var(--sp-action-primary-active)]"
                >
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <path d="M10 3.33325V16.6666M3.33337 9.99992H16.6667" stroke="currentColor" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span>Add Monitor</span>
                </a>
            </div>
        </div>

        <livewire:monitor-overview />
    </main>
@endsection
