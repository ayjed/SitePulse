<div data-owner-session
    @if (session('owner_session_started')) data-session-started @endif
    data-status-url="{{ route('owner-session.status', absolute: false) }}"
    data-extend-url="{{ route('owner-session.extend', absolute: false) }}"
    data-page-token="{{ csrf_token() }}">
    <div role="status" class="sr-only" data-session-announcement></div>
    <section hidden tabindex="-1" role="dialog" aria-labelledby="session-warning-title" aria-describedby="session-warning-description"
        class="mx-auto my-4 max-w-2xl rounded-lg border border-stone-500 bg-white px-4 py-4 dark:bg-stone-900"
        data-session-warning>
        <h2 id="session-warning-title" class="text-lg font-semibold">Your session is about to expire</h2>
        <p id="session-warning-description" class="mt-2">Stay signed in to continue working. Extending your session keeps your current page and unsaved changes.</p>
        <p class="mt-2 font-medium" data-session-countdown></p>
        <div role="alert" class="mt-2 font-medium" data-session-error></div>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <button type="button" data-session-extend class="min-h-[44px] rounded-md border border-stone-500 px-3 py-2 font-semibold hover:underline aria-disabled:opacity-70">Stay signed in</button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="min-h-[44px] rounded-md border border-stone-500 px-3 py-2 font-semibold hover:underline">Sign out</button>
            </form>
        </div>
    </section>
    <section hidden tabindex="-1" aria-labelledby="session-check-title"
        class="mx-auto my-4 max-w-2xl rounded-lg border border-stone-500 bg-white px-4 py-4 dark:bg-stone-900"
        data-session-unconfirmed>
        <h1 id="session-check-title" class="text-lg font-semibold">Check your session</h1>
        <p class="mt-2">SitePulse could not verify your session. Check your connection and try again.</p>
        <button type="button" class="mt-3 min-h-[44px] rounded-md border border-stone-500 px-3 py-2 font-semibold hover:underline"
            data-session-retry>Check session again</button>
    </section>
    <section hidden tabindex="-1" aria-labelledby="session-ended-title"
        class="mx-auto my-4 max-w-2xl rounded-lg border border-stone-500 bg-white px-4 py-4 dark:bg-stone-900"
        data-session-expired>
        <h1 id="session-ended-title" class="text-lg font-semibold">Sign in again</h1>
        <p class="mt-2">This page's session has ended. Sign in to continue.</p>
        <a class="mt-3 inline-flex min-h-[44px] items-center rounded-md border border-stone-500 px-3 py-2 font-semibold underline" href="{{ route('login') }}">Go to sign in</a>
    </section>
</div>
