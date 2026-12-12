@extends('layouts.app')

@section('title', 'SitePulse — Self-hosted website monitoring')

@section('body')
    @php
        $githubUrl = 'https://github.com/ayjed/SitePulse';
        $docsUrl = 'https://github.com/ayjed/SitePulse#readme';
        $licenseUrl = 'https://github.com/ayjed/SitePulse/blob/main/LICENSE';
        $authActionUrl = auth()->check() ? route('dashboard') : route('login');
        $showcaseMonitors = [
            [
                'name' => 'Customer Portal',
                'url' => 'https://portal.example.test',
                'status' => \App\Enums\MonitorStatus::OPERATIONAL,
                'checked_at' => '2026-12-05 17:44:12',
                'latency' => '118 ms',
            ],
            [
                'name' => 'Checkout API',
                'url' => 'https://api.example.test',
                'status' => \App\Enums\MonitorStatus::PENDING_DOWN,
                'checked_at' => '2026-12-05 17:44:05',
                'latency' => '1420 ms',
            ],
            [
                'name' => 'Developer Docs',
                'url' => 'https://docs.example.test',
                'status' => \App\Enums\MonitorStatus::DOWN,
                'checked_at' => '2026-12-05 17:43:50',
                'latency' => 'No data',
            ],
        ];
    @endphp

    <div class="min-h-screen bg-[var(--sp-bg-canvas)] text-[var(--sp-text-primary)]">
        <header class="mx-auto w-full max-w-[1344px] px-4 pt-3 sm:px-6 lg:px-8" data-mobile-nav-root>
            <nav aria-label="Primary" class="flex flex-col py-2">
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 md:gap-x-6">
                    <div class="flex min-w-0 flex-wrap items-center gap-x-6 gap-y-2 lg:gap-x-8">
                        <a
                            href="{{ url('/') }}"
                            class="inline-flex min-h-[44px] max-w-full shrink-0 items-center rounded-[var(--sp-radius-control)] transition-opacity hover:opacity-90"
                        >
                            <x-sitepulse-logo variant="horizontal" size="sm" label="SitePulse" />
                        </a>

                        <div class="hidden flex-wrap items-center gap-x-6 gap-y-1 md:flex">
                            <a
                                href="#features"
                                class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] text-sm font-medium text-[var(--sp-text-primary)] transition-colors hover:text-[var(--sp-text-link)]"
                            >
                                Features
                            </a>
                            <a
                                href="#self-hosted"
                                class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] text-sm font-medium text-[var(--sp-text-primary)] transition-colors hover:text-[var(--sp-text-link)]"
                            >
                                Self-hosted
                            </a>
                            <a
                                href="{{ $docsUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] text-sm font-medium text-[var(--sp-text-primary)] transition-colors hover:text-[var(--sp-text-link)]"
                            >
                                Documentation
                            </a>
                        </div>
                    </div>

                    <div class="flex min-w-0 max-w-full flex-wrap items-center gap-1.5 sm:gap-3">
                        <a
                            href="{{ $githubUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[44px] min-w-[44px] max-w-full items-center justify-center gap-2 rounded-[var(--sp-radius-control)] px-2 text-sm font-medium text-[var(--sp-text-primary)] transition-colors hover:bg-[var(--sp-bg-hover)] hover:text-[var(--sp-text-link)] md:min-w-0 md:px-3"
                        >
                            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                                <path d="M9 1.5C4.85775 1.5 1.5 4.863 1.5 9.01275C1.5 12.3315 3.64875 15.1477 6.62925 16.1407C7.00425 16.2098 7.14075 15.978 7.14075 15.7785C7.14075 15.6007 7.13475 15.1275 7.131 14.5012C5.0445 14.955 4.60425 13.494 4.60425 13.494C4.26375 12.6255 3.77175 12.3945 3.77175 12.3945C3.09075 11.9295 3.8235 11.9385 3.8235 11.9385C4.57575 11.991 4.971 12.7125 4.971 12.7125C5.64 13.86 6.72675 13.5285 7.1535 13.3365C7.2225 12.8512 7.416 12.5205 7.6305 12.333C5.9655 12.1433 4.21425 11.4983 4.21425 8.61975C4.21425 7.8 4.50675 7.12875 4.986 6.60375C4.90875 6.414 4.6515 5.64975 5.0595 4.61625C5.0595 4.61625 5.6895 4.41375 7.122 5.38575C7.73407 5.21882 8.36558 5.13383 9 5.133C9.6375 5.136 10.2788 5.21925 10.878 5.38575C12.3098 4.41375 12.9383 4.6155 12.9383 4.6155C13.3478 5.64975 13.0898 6.414 13.0133 6.60375C13.4933 7.12875 13.7843 7.8 13.7843 8.61975C13.7843 11.5057 12.03 12.141 10.3598 12.327C10.629 12.5588 10.8683 13.017 10.8683 13.7183C10.8683 14.7218 10.8593 15.5325 10.8593 15.7785C10.8593 15.9795 10.9943 16.2135 11.3753 16.14C12.8687 15.6391 14.167 14.6815 15.0866 13.4025C16.0062 12.1236 16.5006 10.588 16.5 9.01275C16.5 4.863 13.1415 1.5 9 1.5Z" fill="currentColor" />
                            </svg>
                            <span class="sr-only md:not-sr-only">GitHub</span>
                        </a>

                        <a
                            href="{{ $authActionUrl }}"
                            class="inline-flex min-h-[44px] max-w-full items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-3.5 py-2 text-center text-sm font-semibold text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)] md:px-4 md:font-normal"
                        >
                            @auth
                                Dashboard
                            @else
                                <span class="md:hidden">Sign in</span>
                                <span class="hidden md:inline">Owner sign in</span>
                            @endauth
                        </a>

                        <button
                            type="button"
                            class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[var(--sp-radius-control)] border border-transparent text-[var(--sp-text-primary)] transition-colors hover:bg-[var(--sp-bg-hover)] md:hidden forced-colors:border-[ButtonText]"
                            aria-expanded="false"
                            aria-controls="public-mobile-nav"
                            aria-label="Open menu"
                            data-mobile-nav-toggle
                            data-aria-closed="Open menu"
                            data-aria-open="Close menu"
                        >
                            <svg data-nav-icon-closed width="22" height="22" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                                <path d="M3.66675 5.5H18.3334M3.66675 11H18.3334M3.66675 16.5H18.3334" stroke="currentColor" stroke-width="1.66667" stroke-linecap="round" />
                            </svg>
                            <svg data-nav-icon-open class="hidden" width="22" height="22" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                                <path d="M5.5 5.5L16.5 16.5M16.5 5.5L5.5 16.5" stroke="currentColor" stroke-width="1.66667" stroke-linecap="round" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div
                    id="public-mobile-nav"
                    class="mt-2 hidden flex-col items-stretch gap-1 rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-2 md:hidden"
                >
                    <a
                        href="#features"
                        class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] px-3 py-2 text-sm font-medium text-[var(--sp-text-primary)] hover:bg-[var(--sp-bg-hover)]"
                    >
                        Features
                    </a>
                    <a
                        href="#self-hosted"
                        class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] px-3 py-2 text-sm font-medium text-[var(--sp-text-primary)] hover:bg-[var(--sp-bg-hover)]"
                    >
                        Self-hosted
                    </a>
                    <a
                        href="{{ $docsUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] px-3 py-2 text-sm font-medium text-[var(--sp-text-primary)] hover:bg-[var(--sp-bg-hover)]"
                    >
                        Documentation
                    </a>
                    <a
                        href="{{ $githubUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center rounded-[var(--sp-radius-control)] px-3 py-2 text-sm font-medium text-[var(--sp-text-primary)] hover:bg-[var(--sp-bg-hover)]"
                    >
                        GitHub
                    </a>
                </div>
            </nav>
        </header>

        <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-[1344px] px-4 sm:px-6 lg:px-8">
            <section class="pt-5 pb-6 lg:grid lg:grid-cols-[minmax(0,500px)_minmax(0,1fr)] lg:items-center lg:gap-10 lg:py-[52px]">
                <div class="min-w-0">
                    <div class="inline-flex max-w-full flex-wrap items-center gap-2 rounded-full border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-selected)] px-3 py-1 text-xs font-semibold leading-[1.333] text-[var(--sp-text-primary)]">
                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                            <path d="M7.00008 1.16675C3.77841 1.16675 1.16675 3.78241 1.16675 7.01C1.16675 9.59125 2.838 11.7817 5.15617 12.554C5.44783 12.6077 5.554 12.4274 5.554 12.2722C5.554 12.134 5.54933 11.7659 5.54641 11.2788C3.92358 11.6317 3.58116 10.4954 3.58116 10.4954C3.31633 9.81991 2.93367 9.64025 2.93367 9.64025C2.404 9.27858 2.97391 9.28558 2.97391 9.28558C3.559 9.32642 3.86641 9.88758 3.86641 9.88758C4.38675 10.7801 5.232 10.5222 5.56392 10.3729C5.61758 9.9955 5.76808 9.73825 5.93492 9.59242C4.63991 9.44483 3.27783 8.94317 3.27783 6.70433C3.27783 6.06675 3.50533 5.54467 3.87808 5.13633C3.818 4.98875 3.61791 4.39433 3.93525 3.5905C3.93525 3.5905 4.42525 3.433 5.53942 4.189C6.01547 4.05916 6.50664 3.99306 7.00008 3.99241C7.49591 3.99475 7.99467 4.0595 8.46075 4.189C9.57433 3.433 10.0632 3.58991 10.0632 3.58991C10.3817 4.39433 10.181 4.98875 10.1215 5.13633C10.4948 5.54467 10.7212 6.06675 10.7212 6.70433C10.7212 8.949 9.35675 9.44308 8.05766 9.58775C8.26708 9.768 8.45317 10.1244 8.45317 10.6698C8.45317 11.4503 8.44617 12.0809 8.44617 12.2722C8.44617 12.4286 8.55117 12.6106 8.8475 12.5534C10.0091 12.1638 11.0189 11.419 11.7341 10.4243C12.4494 9.42954 12.8339 8.23518 12.8334 7.01C12.8334 3.78241 10.2212 1.16675 7.00008 1.16675Z" fill="currentColor" />
                        </svg>
                        <span>Open source · Self-hosted</span>
                    </div>

                    <h1 class="mt-3.5 break-words text-[2.125rem] leading-[1.18] font-bold tracking-[-0.02em] text-[var(--sp-text-primary)] lg:mt-4 lg:text-[3rem] lg:leading-[1.125]">
                        Know when your<br class="hidden sm:inline"> websites go down.
                    </h1>

                    <p class="mt-3.5 text-[0.9375rem] leading-[1.47] text-[var(--sp-text-secondary)] lg:mt-4 lg:text-[1.0625rem] lg:leading-[1.53]">
                        A self-hosted website monitoring tool that checks uptime, tracks TLS certificate expiry and helps you respond to incidents quickly.
                    </p>

                    <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center lg:mt-6">
                        <a
                            href="{{ $githubUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[44px] w-full max-w-full items-center justify-center gap-2 rounded-[var(--sp-radius-control)] border border-[var(--sp-action-primary-border)] bg-[var(--sp-action-primary-bg)] px-5 py-2.5 text-center text-[0.9375rem] leading-snug font-semibold text-[var(--sp-action-primary-text)] transition-colors hover:bg-[var(--sp-action-primary-hover)] active:bg-[var(--sp-action-primary-active)] sm:w-auto"
                        >
                            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                                <path d="M9 1.5C4.85775 1.5 1.5 4.863 1.5 9.01275C1.5 12.3315 3.64875 15.1477 6.62925 16.1407C7.00425 16.2098 7.14075 15.978 7.14075 15.7785C7.14075 15.6007 7.13475 15.1275 7.131 14.5012C5.0445 14.955 4.60425 13.494 4.60425 13.494C4.26375 12.6255 3.77175 12.3945 3.77175 12.3945C3.09075 11.9295 3.8235 11.9385 3.8235 11.9385C4.57575 11.991 4.971 12.7125 4.971 12.7125C5.64 13.86 6.72675 13.5285 7.1535 13.3365C7.2225 12.8512 7.416 12.5205 7.6305 12.333C5.9655 12.1433 4.21425 11.4983 4.21425 8.61975C4.21425 7.8 4.50675 7.12875 4.986 6.60375C4.90875 6.414 4.6515 5.64975 5.0595 4.61625C5.0595 4.61625 5.6895 4.41375 7.122 5.38575C7.73407 5.21882 8.36558 5.13383 9 5.133C9.6375 5.136 10.2788 5.21925 10.878 5.38575C12.3098 4.41375 12.9383 4.6155 12.9383 4.6155C13.3478 5.64975 13.0898 6.414 13.0133 6.60375C13.4933 7.12875 13.7843 7.8 13.7843 8.61975C13.7843 11.5057 12.03 12.141 10.3598 12.327C10.629 12.5588 10.8683 13.017 10.8683 13.7183C10.8683 14.7218 10.8593 15.5325 10.8593 15.7785C10.8593 15.9795 10.9943 16.2135 11.3753 16.14C12.8687 15.6391 14.167 14.6815 15.0866 13.4025C16.0062 12.1236 16.5006 10.588 16.5 9.01275C16.5 4.863 13.1415 1.5 9 1.5Z" fill="currentColor" />
                            </svg>
                            <span>View on GitHub</span>
                        </a>

                        <a
                            href="{{ $authActionUrl }}"
                            class="inline-flex min-h-[44px] w-full max-w-full items-center justify-center rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-5 py-2.5 text-center text-sm leading-snug font-medium text-[var(--sp-action-secondary-text)] transition-colors hover:bg-[var(--sp-action-secondary-hover)] sm:w-auto"
                        >
                            @auth
                                Dashboard
                            @else
                                Owner sign in
                            @endauth
                        </a>
                    </div>

                    <ul class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-[0.8125rem] leading-[1.385] font-medium text-[var(--sp-text-secondary)] lg:mt-5">
                        <li class="inline-flex items-center gap-1.5">
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" class="text-[var(--sp-text-link)]">
                                <path d="M2.91675 7.00016L5.83341 9.91683L11.6667 4.0835" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span>Uptime monitoring</span>
                        </li>
                        <li class="inline-flex items-center gap-1.5">
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" class="text-[var(--sp-text-link)]">
                                <path d="M2.91675 7.00016L5.83341 9.91683L11.6667 4.0835" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span>TLS expiry checks</span>
                        </li>
                        <li class="inline-flex items-center gap-1.5">
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" class="text-[var(--sp-text-link)]">
                                <path d="M2.91675 7.00016L5.83341 9.91683L11.6667 4.0835" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span>Incident alerts</span>
                        </li>
                    </ul>
                </div>

                {{-- Desktop product showcase --}}
                <div class="relative mt-8 hidden min-w-0 px-4 py-7 lg:mt-0 lg:px-6 lg:py-8 md:block" aria-hidden="true">
                    <svg
                        class="sp-showcase-backdrop pointer-events-none absolute inset-0 h-full w-full"
                        viewBox="0 0 741 393"
                        fill="none"
                        preserveAspectRatio="none"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true"
                        focusable="false"
                    >
                        <path d="M98.5399 55.1654C242.56 22.3226 485.12 -16.4917 648.09 7.394C742.84 20.8297 754.21 126.823 727.68 240.28C701.15 353.737 640.51 386.58 481.33 371.651C322.15 356.723 200.87 404.494 83.3799 389.565C-7.58007 377.623 -15.1601 276.108 15.1599 165.637C37.8999 82.0369 45.4799 67.1083 98.5399 55.1654Z" fill="var(--sp-showcase-backdrop)" />
                    </svg>

                    <div class="sp-showcase-badge relative z-10 overflow-hidden rounded-[var(--sp-radius-lg)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-canvas)] shadow-[var(--sp-shadow-2)]">
                        <div class="flex items-center justify-between gap-3 border-b border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] px-4 py-2">
                            <div class="flex items-center gap-3">
                                <x-sitepulse-logo variant="horizontal" size="sm" label="SitePulse" />
                                <span class="rounded bg-[var(--sp-bg-selected)] px-2 py-0.5 text-[11px] font-semibold text-[var(--sp-text-link)]">Dashboard</span>
                                <span class="px-2 py-0.5 text-[11px] font-medium text-[var(--sp-text-secondary)]">Monitors</span>
                            </div>
                            <div class="flex items-center gap-3 text-[11px]">
                                <span class="hidden text-[var(--sp-text-secondary)] sm:inline">Owner (owner@example.test)</span>
                                <span class="font-medium text-[var(--sp-text-link)]">Sign out</span>
                            </div>
                        </div>

                        <div class="space-y-3 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[15px] font-bold leading-5 text-[var(--sp-text-primary)]">Dashboard</p>
                                    <p class="text-[11px] leading-4 text-[var(--sp-text-secondary)]">Overview of your website monitors and their current status.</p>
                                </div>
                                <div class="flex items-center gap-1.5 text-[11px]">
                                    <span class="rounded-[var(--sp-radius-control)] border border-[var(--sp-border-strong)] bg-[var(--sp-action-secondary-bg)] px-2.5 py-1 font-medium text-[var(--sp-action-secondary-text)]">Manage Monitors</span>
                                    <span class="inline-flex items-center gap-1 rounded-[var(--sp-radius-control)] border border-[var(--sp-action-primary-border)] bg-[var(--sp-action-primary-bg)] px-2.5 py-1 font-semibold text-[var(--sp-action-primary-text)]">+ Add Monitor</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-4 gap-2">
                                <div class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-2.5">
                                    <p class="text-[11px] font-medium text-[var(--sp-text-secondary)]">Monitors</p>
                                    <p class="mt-0.5 text-[16px] font-bold leading-5 text-[var(--sp-text-primary)]">18</p>
                                    <p class="mt-0.5 text-[9.5px] leading-3 tracking-[-0.01em] text-[var(--sp-text-muted)]">17 checked · 1 not checked</p>
                                </div>
                                <div class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-2.5">
                                    <p class="text-[11px] font-medium text-[var(--sp-text-secondary)]">Operational</p>
                                    <p class="mt-0.5 text-[16px] font-bold leading-5 text-[var(--sp-text-primary)]">13</p>
                                    <p class="mt-0.5 text-[9.5px] leading-3 tracking-[-0.01em] text-[var(--sp-text-muted)]">Latest successful check</p>
                                </div>
                                <div class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-2.5">
                                    <p class="text-[11px] font-medium text-[var(--sp-text-secondary)]">Down &amp; Degraded</p>
                                    <p class="mt-0.5 text-[16px] font-bold leading-5 text-[var(--sp-text-primary)]">3</p>
                                    <p class="mt-0.5 text-[9.5px] leading-3 tracking-[-0.01em] text-[var(--sp-text-muted)]">1 degraded · 1 down · 1 recovering</p>
                                </div>
                                <div class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-2.5">
                                    <p class="text-[11px] font-medium text-[var(--sp-text-secondary)]">Paused</p>
                                    <p class="mt-0.5 text-[16px] font-bold leading-5 text-[var(--sp-text-primary)]">1</p>
                                    <p class="mt-0.5 text-[9.5px] leading-3 tracking-[-0.01em] text-[var(--sp-text-muted)]">Monitoring stopped</p>
                                </div>
                            </div>

                            <div class="rounded-[var(--sp-radius-md)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)]">
                                <div class="flex items-center justify-between border-b border-[var(--sp-border-subtle)] px-3 py-2">
                                    <span class="text-xs font-semibold text-[var(--sp-text-primary)]">Monitor status</span>
                                    <span class="rounded border border-[var(--sp-border-subtle)] px-2 py-0.5 text-[10px] font-medium text-[var(--sp-text-secondary)]">Refresh</span>
                                </div>

                                <div class="divide-y divide-[var(--sp-border-subtle)] text-[11px]">
                                    <div class="grid grid-cols-[1.5fr_1fr_1.1fr_0.6fr] items-center gap-2 bg-[var(--sp-bg-subtle)] px-3 py-1.5 text-[10px] font-semibold text-[var(--sp-text-secondary)]">
                                        <span>Monitor</span>
                                        <span>Status</span>
                                        <span>Last check (UTC)</span>
                                        <span class="text-right">Latency</span>
                                    </div>

                                    @foreach ($showcaseMonitors as $item)
                                        <div class="grid grid-cols-[1.5fr_1fr_1.1fr_0.6fr] items-center gap-2 px-3 py-2">
                                            <div class="min-w-0">
                                                <p class="truncate font-medium text-[var(--sp-text-primary)]">{{ $item['name'] }}</p>
                                                <p class="truncate font-mono text-[10px] text-[var(--sp-text-secondary)]">{{ $item['url'] }}</p>
                                            </div>
                                            <div>
                                                <x-monitor-status-badge :status="$item['status']" />
                                            </div>
                                            <span class="font-mono text-[10px] text-[var(--sp-text-secondary)]">{{ $item['checked_at'] }}</span>
                                            <span class="text-right font-mono text-[10px] text-[var(--sp-text-secondary)]">{{ $item['latency'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Mobile compact landscape showcase --}}
                <div class="relative mt-6 px-2 py-4 md:hidden" aria-hidden="true">
                    <svg
                        class="sp-showcase-backdrop pointer-events-none absolute inset-0 h-full w-full"
                        viewBox="0 0 344 250"
                        fill="none"
                        preserveAspectRatio="none"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true"
                        focusable="false"
                    >
                        <path d="M45.76 35.1053C112.64 14.2053 225.28 -10.4947 300.96 4.70527C344.96 13.2553 350.24 80.7053 337.92 152.905C325.6 225.105 297.44 246.005 223.52 236.505C149.6 227.005 93.28 257.405 38.72 247.905C-3.52 240.305 -7.04 175.705 7.04 105.405C17.6 52.2053 21.12 42.7053 45.76 35.1053Z" fill="var(--sp-showcase-backdrop)" />
                    </svg>

                    <div class="sp-showcase-badge relative z-10 overflow-hidden rounded-[var(--sp-radius-lg)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] p-3 shadow-[var(--sp-shadow-2)]">
                        <div class="flex items-center justify-between gap-2 pb-2.5">
                            <div class="flex items-center gap-2">
                                <x-sitepulse-logo variant="horizontal" size="sm" label="SitePulse" />
                                <span class="rounded bg-[var(--sp-bg-selected)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--sp-text-link)]">Dashboard</span>
                                <span class="px-1 py-0.5 text-[10px] font-medium text-[var(--sp-text-secondary)]">Monitors</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-4 gap-1.5 pb-2.5">
                            <div class="rounded-[var(--sp-radius-control)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-canvas)] px-2 py-1.5">
                                <p class="truncate text-[9px] font-medium text-[var(--sp-text-secondary)]">Monitors</p>
                                <p class="text-sm font-bold leading-4 text-[var(--sp-text-primary)]">18</p>
                            </div>
                            <div class="rounded-[var(--sp-radius-control)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-canvas)] px-2 py-1.5">
                                <p class="truncate text-[9px] font-medium text-[var(--sp-text-secondary)]">Operational</p>
                                <p class="text-sm font-bold leading-4 text-[var(--sp-text-primary)]">13</p>
                            </div>
                            <div class="rounded-[var(--sp-radius-control)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-canvas)] px-2 py-1.5">
                                <p class="truncate text-[9px] font-medium text-[var(--sp-text-secondary)]">Down &amp; Deg.</p>
                                <p class="text-sm font-bold leading-4 text-[var(--sp-text-primary)]">3</p>
                            </div>
                            <div class="rounded-[var(--sp-radius-control)] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-canvas)] px-2 py-1.5">
                                <p class="truncate text-[9px] font-medium text-[var(--sp-text-secondary)]">Paused</p>
                                <p class="text-sm font-bold leading-4 text-[var(--sp-text-primary)]">1</p>
                            </div>
                        </div>

                        <div class="rounded-[var(--sp-radius-control)] border border-[var(--sp-border-subtle)]">
                            <div class="border-b border-[var(--sp-border-subtle)] px-2.5 py-1.5">
                                <span class="text-[10px] font-semibold text-[var(--sp-text-primary)]">Monitor status</span>
                            </div>
                            <div class="divide-y divide-[var(--sp-border-subtle)]">
                                @foreach ($showcaseMonitors as $item)
                                    <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 text-[10px]">
                                        <span class="min-w-0 flex-1 truncate font-medium text-[var(--sp-text-primary)]">{{ $item['name'] }}</span>
                                        <x-monitor-status-badge :status="$item['status']" />
                                        <span class="w-12 shrink-0 text-right font-mono text-[var(--sp-text-secondary)]">{{ $item['latency'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="features" class="grid grid-cols-1 gap-5 pt-6 pb-6 md:grid-cols-[repeat(auto-fit,minmax(min(100%,13rem),1fr))] md:gap-9 lg:pt-6 lg:pb-10">
                <div class="flex min-w-0 items-start gap-3.5">
                    <div class="flex h-[44px] w-[44px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-selected)] text-[var(--sp-text-link)]">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                            <path d="M2.5 9.99984H5.83333L8.33333 4.1665L11.6667 15.8332L14.1667 9.99984H17.5" stroke="currentColor" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="break-words text-base font-semibold leading-[1.375] text-[var(--sp-text-primary)]">Uptime monitoring</h2>
                        <p class="mt-1 break-words text-sm leading-5 text-[var(--sp-text-secondary)]">
                            Check HTTP and HTTPS endpoints at 1–60 minute intervals and get a clear status at a glance.
                        </p>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3.5">
                    <div class="flex h-[44px] w-[44px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-selected)] text-[var(--sp-text-link)]">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                            <path d="M4.99992 9.1665H14.9999C15.9204 9.1665 16.6666 9.9127 16.6666 10.8332V15.8332C16.6666 16.7536 15.9204 17.4998 14.9999 17.4998H4.99992C4.07944 17.4998 3.33325 16.7536 3.33325 15.8332V10.8332C3.33325 9.9127 4.07944 9.1665 4.99992 9.1665Z" stroke="currentColor" stroke-width="1.66667" />
                            <path d="M6.66675 9.16667V5.83333C6.66675 4.94928 7.01794 4.10143 7.64306 3.47631C8.26818 2.85119 9.11603 2.5 10.0001 2.5C10.8841 2.5 11.732 2.85119 12.3571 3.47631C12.9822 4.10143 13.3334 4.94928 13.3334 5.83333V9.16667" stroke="currentColor" stroke-width="1.66667" stroke-linecap="round" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="break-words text-base font-semibold leading-[1.375] text-[var(--sp-text-primary)]">TLS certificate monitoring</h2>
                        <p class="mt-1 break-words text-sm leading-5 text-[var(--sp-text-secondary)]">
                            Inspect remote certificate expiry dates during probes so you're alerted before renewal deadlines.
                        </p>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3.5">
                    <div class="flex h-[44px] w-[44px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-selected)] text-[var(--sp-text-link)]">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                            <path d="M15 6.6665C15 5.34042 14.4732 4.06865 13.5355 3.13097C12.5979 2.19329 11.3261 1.6665 10 1.6665C8.67392 1.6665 7.40215 2.19329 6.46447 3.13097C5.52678 4.06865 5 5.34042 5 6.6665C5 12.4998 2.5 14.1665 2.5 14.1665H17.5C17.5 14.1665 15 12.4998 15 6.6665Z" stroke="currentColor" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M11.4414 17.5C11.2949 17.7526 11.0846 17.9622 10.8316 18.1079C10.5786 18.2537 10.2918 18.3304 9.99977 18.3304C9.70779 18.3304 9.42093 18.2537 9.16792 18.1079C8.9149 17.9622 8.70461 17.7526 8.55811 17.5" stroke="currentColor" stroke-width="1.66667" stroke-linecap="round" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="break-words text-base font-semibold leading-[1.375] text-[var(--sp-text-primary)]">Incident alerts</h2>
                        <p class="mt-1 break-words text-sm leading-5 text-[var(--sp-text-secondary)]">
                            See when something goes down, transitions through recovering, or resolves with queued alerts.
                        </p>
                    </div>
                </div>
            </section>

            <section id="self-hosted" class="rounded-[14px] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-selected)] p-[18px] lg:flex lg:flex-wrap lg:items-center lg:justify-between lg:gap-9 lg:px-9 lg:py-7">
                <div class="grid min-w-0 flex-1 grid-cols-[44px_minmax(0,1fr)] items-center gap-x-3.5 gap-y-2.5 lg:max-w-[760px] lg:grid-cols-[52px_minmax(0,1fr)] lg:items-start lg:gap-x-4 lg:gap-y-1">
                    <div class="col-start-1 row-start-1 flex h-[44px] w-[44px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--sp-border-subtle)] bg-[var(--sp-bg-surface)] text-[var(--sp-text-link)] lg:row-span-2 lg:h-[52px] lg:w-[52px]">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                            <path d="M16 18L22 12L16 6M8 6L2 12L8 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <h2 class="col-start-2 row-start-1 break-words text-lg font-semibold leading-[1.333] text-[var(--sp-text-primary)] lg:text-xl lg:leading-[1.3]">Open source and self-hosted</h2>
                    <p class="col-span-2 row-start-2 break-words text-sm leading-[1.5] text-[var(--sp-text-secondary)] lg:col-span-1 lg:col-start-2">
                        Keep control of your monitoring, your data and your infrastructure. Built on Laravel and Livewire to run cleanly on SQLite WAL or MySQL 8.0 with a 1-minute scheduler.
                    </p>
                </div>

                <ul class="mt-4 flex min-w-0 max-w-full flex-col gap-2 text-[0.8125rem] font-medium leading-[1.385] text-[var(--sp-text-primary)] lg:mt-0">
                    <li class="inline-flex items-center gap-2">
                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" class="shrink-0 text-[var(--sp-text-link)]">
                            <path d="M2.91675 7.00016L5.83341 9.91683L11.6667 4.0835" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span>MIT licensed · ayjed/SitePulse</span>
                    </li>
                    <li class="inline-flex items-center gap-2">
                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" class="shrink-0 text-[var(--sp-text-link)]">
                            <path d="M2.91675 7.00016L5.83341 9.91683L11.6667 4.0835" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span>No vendor lock-in</span>
                    </li>
                    <li class="inline-flex items-center gap-2">
                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" class="shrink-0 text-[var(--sp-text-link)]">
                            <path d="M2.91675 7.00016L5.83341 9.91683L11.6667 4.0835" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span>Runs on your infrastructure</span>
                    </li>
                </ul>
            </section>
        </main>

        <footer class="mx-auto mt-6 w-full max-w-[1344px] px-4 pb-8 sm:px-6 lg:mt-8 lg:px-8 lg:pb-11">
            <div class="flex flex-col gap-3 border-t border-[var(--sp-border-subtle)] pt-5 md:flex-row md:items-center md:justify-between lg:pt-6">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <x-sitepulse-logo variant="horizontal" size="sm" label="SitePulse" />
                    <span class="text-xs leading-4 text-[var(--sp-text-secondary)] sm:text-[0.8125rem] sm:leading-[1.385]">
                        A self-hosted website monitoring tool.
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs font-medium text-[var(--sp-text-primary)] sm:gap-x-6 sm:text-[0.8125rem]">
                    <a
                        href="{{ $githubUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[var(--sp-radius-control)] transition-colors hover:text-[var(--sp-text-link)]"
                    >
                        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                            <path d="M7.5 1.25C4.04813 1.25 1.25 4.0525 1.25 7.51062C1.25 10.2762 3.04063 12.6231 5.52438 13.4506C5.83688 13.5081 5.95063 13.315 5.95063 13.1488C5.95063 13.0006 5.94563 12.6063 5.9425 12.0844C4.20375 12.4625 3.83688 11.245 3.83688 11.245C3.55313 10.5212 3.14313 10.3288 3.14313 10.3288C2.57563 9.94125 3.18625 9.94875 3.18625 9.94875C3.81313 9.9925 4.1425 10.5938 4.1425 10.5938C4.7 11.55 5.60563 11.2738 5.96125 11.1138C6.01875 10.7094 6.18 10.4338 6.35875 10.2775C4.97125 10.1194 3.51188 9.58188 3.51188 7.18313C3.51188 6.5 3.75563 5.94063 4.155 5.50313C4.09063 5.345 3.87625 4.70812 4.21625 3.84687C4.21625 3.84687 4.74125 3.67812 5.935 4.48812C6.44506 4.34901 6.97131 4.27819 7.5 4.2775C8.03125 4.28 8.56563 4.34937 9.065 4.48812C10.2581 3.67812 10.7819 3.84625 10.7819 3.84625C11.1231 4.70812 10.9081 5.345 10.8444 5.50313C11.2444 5.94063 11.4869 6.5 11.4869 7.18313C11.4869 9.58813 10.025 10.1175 8.63313 10.2725C8.8575 10.4656 9.05688 10.8475 9.05688 11.4319C9.05688 12.2681 9.04938 12.9438 9.04938 13.1488C9.04938 13.3162 9.16188 13.5113 9.47938 13.45C10.7239 13.0326 11.8058 12.2346 12.5722 11.1688C13.3385 10.103 13.7505 8.82332 13.75 7.51062C13.75 4.0525 10.9513 1.25 7.5 1.25Z" fill="currentColor" />
                        </svg>
                        <span>GitHub</span>
                    </a>

                    <a
                        href="{{ $docsUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[var(--sp-radius-control)] transition-colors hover:text-[var(--sp-text-link)]"
                    >
                        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                            <path d="M2.5 12.1875C2.5 11.7731 2.66462 11.3757 2.95765 11.0826C3.25067 10.7896 3.6481 10.625 4.0625 10.625H12.5M2.5 12.1875C2.5 12.6019 2.66462 12.9993 2.95765 13.2924C3.25067 13.5854 3.6481 13.75 4.0625 13.75H12.5V10.625M2.5 12.1875V2.8125C2.5 2.3981 2.66462 2.00067 2.95765 1.70765C3.25067 1.41462 3.6481 1.25 4.0625 1.25H12.5V10.625" stroke="currentColor" stroke-width="1.1875" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span>Documentation</span>
                    </a>

                    <a
                        href="{{ $licenseUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[var(--sp-radius-control)] transition-colors hover:text-[var(--sp-text-link)]"
                    >
                        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                            <path d="M7.5 1.875V4.375M7.5 4.375V13.125M7.5 4.375H3.125M7.5 4.375H11.875M7.5 13.125H5M7.5 13.125H10M3.125 4.375L1.875 8.75C1.875 9.08152 2.0067 9.39946 2.24112 9.63388C2.47554 9.8683 2.79348 10 3.125 10C3.45652 10 3.77446 9.8683 4.00888 9.63388C4.2433 9.39946 4.375 9.08152 4.375 8.75L3.125 4.375ZM11.875 4.375L10.625 8.75C10.625 9.08152 10.7567 9.39946 10.9911 9.63388C11.2255 9.8683 11.5435 10 11.875 10C12.2065 10 12.5245 9.8683 12.7589 9.63388C12.9933 9.39946 13.125 9.08152 13.125 8.75L11.875 4.375Z" stroke="currentColor" stroke-width="1.125" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span>MIT License</span>
                    </a>
                </div>
            </div>
        </footer>
    </div>
@endsection
