@extends('layouts.app')

@section('title', $monitor->name.' | Monitors | '.config('app.name', 'SitePulse'))

@section('body')
    <div class="min-h-screen">
        @include('partials.owner-header', ['owner' => $owner])

        <main class="mx-auto max-w-[1280px] px-4 py-6 sm:px-6 lg:px-8">
            <a
                href="{{ route('monitors.index') }}"
                class="inline-flex min-h-[44px] items-center gap-2 rounded-[var(--sp-radius-xs)] text-sm font-medium text-[var(--sp-text-link)] hover:underline md:hidden"
            >
                <span aria-hidden="true">←</span> All monitors
            </a>

            <nav aria-label="Breadcrumb" class="mb-4 hidden flex-wrap items-center gap-1.5 text-sm leading-5 md:flex">
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] px-2 text-[var(--sp-text-link)] transition-colors hover:bg-[var(--sp-bg-hover)] hover:underline"
                >
                    Dashboard
                </a>
                <span aria-hidden="true" class="text-[var(--sp-text-secondary)]">/</span>
                <a
                    href="{{ route('monitors.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] px-2 text-[var(--sp-text-link)] transition-colors hover:bg-[var(--sp-bg-hover)] hover:underline"
                >
                    Monitors
                </a>
                <span aria-hidden="true" class="text-[var(--sp-text-secondary)]">/</span>
                <span aria-current="page" class="min-w-0 wrap-anywhere px-2 font-medium text-[var(--sp-text-primary)]">
                    {{ $monitor->name }}
                </span>
            </nav>

            @if (session('status'))
                <x-feedback-banner variant="success" role="status" aria-live="polite" class="mb-5 font-medium">
                    {{ session('status') }}
                </x-feedback-banner>
            @endif

            <livewire:monitor-detail :monitor="$monitor" />
        </main>
    </div>
@endsection
