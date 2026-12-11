<div role="status" class="sr-only" data-session-announcement></div>

<div class="px-4 sm:px-6">
    <section
        hidden
        tabindex="-1"
        role="dialog"
        aria-labelledby="session-warning-title"
        aria-describedby="session-warning-description"
        class="mx-auto my-4 max-w-2xl rounded-[var(--sp-radius-md)] border border-[var(--sp-status-warning-border)] bg-[var(--sp-status-warning-bg)] px-4 py-4 shadow-[var(--sp-shadow-1)] sm:px-5"
        data-session-warning
    >
        <h2 id="session-warning-title" class="text-lg font-semibold leading-7 text-[var(--sp-status-warning-fg)]">
            Your session is about to expire
        </h2>
        <p class="mt-1.5 text-xs font-medium leading-4 text-[var(--sp-status-warning-fg)]" data-session-countdown></p>
        <p id="session-warning-description" class="mt-2 text-sm leading-5 text-[var(--sp-text-primary)]">
            Stay signed in to continue working. Extending your session keeps your current page and unsaved changes.
        </p>
        <div role="alert" class="mt-2 text-sm font-medium text-[var(--sp-status-error-fg)]" data-session-error></div>
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button
                type="button"
                data-session-extend
                class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-action-primary-border)] bg-[var(--sp-action-primary-bg)] px-4 py-2 text-sm font-semibold text-[var(--sp-action-primary-text)] transition-colors hover:bg-[var(--sp-action-primary-hover)] active:bg-[var(--sp-action-primary-active)] aria-disabled:opacity-60"
            >
                Stay signed in
            </button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-4 py-2 text-sm font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)]"
                >
                    Sign out
                </button>
            </form>
        </div>
    </section>
</div>
