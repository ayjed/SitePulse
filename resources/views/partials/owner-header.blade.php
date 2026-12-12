<header class="border-b border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)]">
    <div
        class="mx-auto flex max-w-[1280px] flex-col gap-2 px-4 py-3 sm:px-6 md:flex-row md:flex-wrap md:items-center md:justify-between md:gap-4"
        data-mobile-nav-root
    >
        <nav
            aria-label="Primary"
            class="flex flex-1 flex-wrap items-center justify-between gap-2 md:flex-initial md:justify-start md:gap-6"
        >
            <a
                href="{{ route('dashboard') }}"
                class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] transition-opacity hover:opacity-90"
            >
                <x-sitepulse-logo variant="horizontal" size="sm" :label="config('app.name', 'SitePulse')" />
            </a>

            <button
                type="button"
                class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-transparent px-4 py-2 text-sm font-medium text-[var(--sp-text-link)] transition-colors hover:bg-[var(--sp-bg-hover)] md:hidden forced-colors:border-[ButtonText]"
                aria-expanded="false"
                aria-controls="owner-nav-links owner-nav-account"
                data-mobile-nav-toggle
                data-label-closed="Menu"
                data-label-open="Close menu"
            >
                <span data-nav-toggle-text>Menu</span>
            </button>

            <div
                id="owner-nav-links"
                class="hidden w-full flex-col items-stretch gap-2 pt-1 md:flex md:w-auto md:flex-row md:items-center md:pt-0"
            >
                <a
                    href="{{ route('dashboard') }}"
                    @if (request()->routeIs('dashboard')) aria-current="page" @endif
                    class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] border border-transparent px-3 py-2 text-sm transition-colors {{ request()->routeIs('dashboard') ? 'bg-[var(--sp-bg-selected)] font-medium text-[var(--sp-text-link)] forced-colors:border-[Highlight]' : 'text-[var(--sp-text-primary)] hover:bg-[var(--sp-bg-hover)]' }}"
                >
                    Dashboard
                </a>

                <a
                    href="{{ route('monitors.index') }}"
                    @if (request()->routeIs('monitors.*')) aria-current="page" @endif
                    class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] border border-transparent px-3 py-2 text-sm transition-colors {{ request()->routeIs('monitors.*') ? 'bg-[var(--sp-bg-selected)] font-medium text-[var(--sp-text-link)] forced-colors:border-[Highlight]' : 'text-[var(--sp-text-primary)] hover:bg-[var(--sp-bg-hover)]' }}"
                >
                    Monitors
                </a>
            </div>
        </nav>

        <div
            id="owner-nav-account"
            class="hidden min-w-0 max-w-full flex-col items-start gap-2 pt-1 md:flex md:w-auto md:flex-row md:flex-wrap md:items-center md:gap-4 md:pt-0"
        >
            <span class="min-w-0 max-w-full wrap-anywhere px-3 py-1 text-sm text-[var(--sp-text-secondary)] md:px-0 md:py-0">
                {{ $owner->name }} ({{ $owner->email }})
            </span>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-transparent px-3 py-2 text-sm font-medium text-[var(--sp-text-link)] transition-colors hover:bg-[var(--sp-bg-hover)] md:px-4 forced-colors:border-[ButtonText]"
                >
                    Sign out
                </button>
            </form>
        </div>
    </div>
</header>
