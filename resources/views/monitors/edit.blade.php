@extends('layouts.app')

@section('title', 'Edit Monitor | '.config('app.name', 'SitePulse'))

@section('body')
    <div class="min-h-screen">
        @include('partials.owner-header', ['owner' => $owner])

        <main class="mx-auto max-w-3xl px-4 py-6 sm:px-6 sm:py-10">
            <h1 id="main-content" tabindex="-1" class="wrap-anywhere text-2xl font-semibold leading-8 tracking-tight text-[var(--sp-text-primary)]">
                Edit Monitor: {{ $monitor->name }}
            </h1>
            <p class="mt-1 text-sm leading-5 text-[var(--sp-text-secondary)]">
                Changing the target URL resets prior probe telemetry cleanly without issuing network checks on save.
            </p>

            <section class="mt-6 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-5 shadow-[var(--sp-shadow-1)] sm:p-6">
                <form method="POST" action="{{ route('monitors.update', $monitor) }}" aria-labelledby="main-content">
                    @csrf
                    @method('PUT')

                    @include('monitors._form', [
                        'monitor' => $monitor,
                        'allowedIntervals' => $allowedIntervals,
                    ])

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-action-primary-border)] bg-[var(--sp-action-primary-bg)] px-5 py-2 text-sm font-semibold text-[var(--sp-action-primary-text)] transition-colors hover:bg-[var(--sp-action-primary-hover)] active:bg-[var(--sp-action-primary-active)]"
                        >
                            Update Monitor
                        </button>
                        <a
                            href="{{ route('monitors.show', $monitor) }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 py-2 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
                        >
                            Cancel
                        </a>
                    </div>
                </form>
            </section>
        </main>
    </div>
@endsection
