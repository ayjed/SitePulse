@extends('layouts.app')

@section('title', 'Monitors | '.config('app.name', 'SitePulse'))

@section('body')
    <div class="min-h-screen">
        @include('partials.owner-header', ['owner' => $owner])

        <main class="mx-auto max-w-[1280px] px-4 py-6 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 id="main-content" tabindex="-1" class="text-2xl font-semibold leading-8 tracking-tight text-[var(--sp-text-primary)] md:text-[32px] md:font-bold md:leading-10">
                        Monitors
                    </h1>
                    <p class="mt-1 text-xs leading-4 text-[var(--sp-text-secondary)] md:text-sm md:leading-5">
                        Configure HTTP and HTTPS endpoints scoped strictly to your owner account.
                    </p>
                </div>

                <div>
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

            @if (session('status'))
                <x-feedback-banner variant="success" role="status" aria-live="polite" class="mt-6 font-medium">
                    {{ session('status') }}
                </x-feedback-banner>
            @endif

            @if (session('error'))
                <x-feedback-banner variant="error" role="alert" aria-live="assertive" class="mt-6 font-medium">
                    {{ session('error') }}
                </x-feedback-banner>
            @endif

            @if ($monitors === null)
                <x-feedback-banner variant="error" role="alert" class="mt-6">
                    <p class="font-semibold">Configured monitors are temporarily unavailable.</p>
                    <p class="mt-1">Reload this page to try loading your monitors again.</p>
                </x-feedback-banner>
            @elseif ($monitors->isEmpty())
                <section class="mt-6 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-8 text-center shadow-[var(--sp-shadow-1)]">
                    <h2 class="text-base font-semibold leading-6 text-[var(--sp-text-primary)]">
                        No monitors configured yet
                    </h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-5 text-[var(--sp-text-secondary)]">
                        Create your first monitor to persist a validated target URL, check interval, timeout, and status expectation.
                    </p>
                    <a
                        href="{{ route('monitors.create') }}"
                        class="mt-5 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[var(--sp-radius-control)] border border-[var(--sp-action-primary-border)] bg-[var(--sp-action-primary-bg)] px-4 text-sm font-semibold text-[var(--sp-action-primary-text)] transition-colors hover:bg-[var(--sp-action-primary-hover)] active:bg-[var(--sp-action-primary-active)]"
                    >
                        Create Monitor
                    </a>
                </section>
            @else
                <p class="mt-6 mb-2 text-xs font-medium text-[var(--sp-text-secondary)] md:hidden">
                    Monitors · scroll horizontally →
                </p>

                <section
                    aria-label="Configured monitors"
                    tabindex="0"
                    class="overflow-x-auto rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] md:mt-6"
                >
                    <table class="w-full border-collapse text-left text-sm">
                        <caption class="sr-only">Configured HTTP and HTTPS monitors</caption>
                        <thead class="border-b border-[var(--sp-border-subtle)] bg-[var(--sp-bg-subtle)] text-xs font-semibold uppercase tracking-wide text-[var(--sp-text-secondary)] dark:bg-[var(--sp-bg-canvas)]">
                            <tr>
                                <th scope="col" class="px-4 py-3 md:px-6">Name &amp; URL</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3">Interval / Timeout</th>
                                <th scope="col" class="px-4 py-3">Expected Codes</th>
                                <th scope="col" class="px-4 py-3 md:pr-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--sp-border-subtle)]">
                            @foreach ($monitors as $monitor)
                                <tr>
                                    <th scope="row" class="min-w-[14rem] max-w-[26rem] px-4 py-4 font-normal md:pl-6">
                                        <a
                                            href="{{ route('monitors.show', $monitor) }}"
                                            class="inline-flex min-h-[44px] max-w-full items-center rounded-[var(--sp-radius-xs)] py-1 text-base font-medium leading-6 text-[var(--sp-text-primary)] underline decoration-[var(--sp-border-strong)] underline-offset-4 transition-colors hover:text-[var(--sp-text-link)] hover:decoration-current"
                                        >
                                            <span class="wrap-anywhere">{{ $monitor->name }}</span>
                                        </a>
                                        <div class="mt-0.5 wrap-anywhere font-mono text-xs leading-4 text-[var(--sp-text-secondary)]">
                                            {{ $monitor->url }}
                                        </div>
                                    </th>
                                    <td class="whitespace-nowrap px-4 py-4 align-middle">
                                        <x-monitor-status-badge :status="$monitor->status" />
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 align-middle font-mono text-sm text-[var(--sp-text-secondary)]">
                                        {{ $monitor->check_interval_minutes }}m / {{ $monitor->timeout_seconds }}s
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 align-middle font-mono text-sm text-[var(--sp-text-secondary)]">
                                        {{ $monitor->expected_status_code_min }}–{{ $monitor->expected_status_code_max }}
                                    </td>
                                    <td class="px-4 py-4 align-middle md:pr-6">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a
                                                href="{{ route('monitors.show', $monitor) }}"
                                                aria-label="View {{ $monitor->name }}"
                                                class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-3 text-xs font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
                                            >
                                                View
                                            </a>
                                            <a
                                                href="{{ route('monitors.edit', $monitor) }}"
                                                aria-label="Edit {{ $monitor->name }}"
                                                class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-3 text-xs font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
                                            >
                                                Edit
                                            </a>
                                            @if ($monitor->isPaused())
                                                <form method="POST" action="{{ route('monitors.resume', $monitor) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        aria-label="Resume {{ $monitor->name }}"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-status-success-border)] bg-[var(--sp-status-success-bg)] px-3 text-xs font-medium text-[var(--sp-status-success-fg)] transition-colors hover:opacity-90"
                                                    >
                                                        Resume
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('monitors.pause', $monitor) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        aria-label="Pause {{ $monitor->name }}"
                                                        class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-status-warning-border)] bg-[var(--sp-status-warning-bg)] px-3 text-xs font-medium text-[var(--sp-status-warning-fg)] transition-colors hover:opacity-90"
                                                    >
                                                        Pause
                                                    </button>
                                                </form>
                                            @endif
                                            <details class="group max-w-full">
                                                <summary
                                                    aria-label="Delete {{ $monitor->name }}"
                                                    class="inline-flex min-h-[44px] cursor-pointer list-none items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-status-error-border)] bg-[var(--sp-action-secondary-bg)] px-3 text-xs font-medium text-[var(--sp-status-error-fg)] transition-colors hover:bg-[var(--sp-status-error-bg)]"
                                                >
                                                    <span class="group-open:hidden">Delete</span>
                                                    <span class="hidden group-open:inline">Cancel</span>
                                                </summary>
                                                <div class="mt-2 min-w-[15rem] max-w-xs rounded-[var(--sp-radius-control)] border border-[var(--sp-status-error-border)] bg-[var(--sp-status-error-bg)] p-3 text-left">
                                                    <p class="text-xs font-semibold text-[var(--sp-status-error-fg)]">
                                                        Delete this monitor?
                                                    </p>
                                                    <p id="delete-monitor-{{ $monitor->id }}-warning" class="mt-1 wrap-anywhere text-xs leading-4 text-[var(--sp-text-primary)]">
                                                        Permanently delete {{ $monitor->name }} ({{ $monitor->url }}). This action cannot be undone.
                                                    </p>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('monitors.destroy', $monitor) }}"
                                                        class="mt-2.5"
                                                        x-data="{ deletionPending: false }"
                                                        x-on:submit="if (deletionPending) { $event.preventDefault() } else { deletionPending = true }"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            type="submit"
                                                            aria-describedby="delete-monitor-{{ $monitor->id }}-warning"
                                                            x-bind:disabled="deletionPending"
                                                            class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] bg-[#B91C1C] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#991B1B] disabled:opacity-60"
                                                        >
                                                            Confirm delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </details>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if ($monitors instanceof \Illuminate\Contracts\Pagination\CursorPaginator && ($monitors->previousPageUrl() || $monitors->nextPageUrl()))
                        <nav aria-label="Monitor pages" class="flex flex-wrap gap-3 border-t border-[var(--sp-border-subtle)] px-4 py-4 sm:px-6">
                            @if ($monitors->previousPageUrl())
                                <a
                                    href="{{ $monitors->previousPageUrl() }}"
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
                                >
                                    Previous page
                                </a>
                            @else
                                <span
                                    aria-disabled="true"
                                    class="inline-flex min-h-[44px] cursor-not-allowed items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-subtle)] bg-[var(--sp-action-disabled-bg)] px-4 text-sm font-medium text-[var(--sp-action-disabled-text)]"
                                >
                                    Previous page
                                </span>
                            @endif

                            @if ($monitors->nextPageUrl())
                                <a
                                    href="{{ $monitors->nextPageUrl() }}"
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
                                >
                                    Next page
                                </a>
                            @else
                                <span
                                    aria-disabled="true"
                                    class="inline-flex min-h-[44px] cursor-not-allowed items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-subtle)] bg-[var(--sp-action-disabled-bg)] px-4 text-sm font-medium text-[var(--sp-action-disabled-text)]"
                                >
                                    Next page
                                </span>
                            @endif
                        </nav>
                    @endif
                </section>
            @endif
        </main>
    </div>
@endsection
