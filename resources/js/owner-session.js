const controls = document.querySelector('[data-owner-session]');
const signedOut = document.querySelector('[data-owner-session-ended]');

if (controls || signedOut) {
    const channel = typeof BroadcastChannel === 'function'
        ? new BroadcastChannel('sitepulse-owner:' + (controls?.dataset.statusUrl ?? signedOut.dataset.ownerSessionEnded))
        : null;

    if (controls) {
        watchOwnerSession(controls, channel);
    } else {
        channel?.postMessage('signed-out');
        channel?.close();
    }
}

function watchOwnerSession(controls, channel) {
    const content = document.getElementById('owner-session-content');
    const warning = controls.querySelector('[data-session-warning]');
    const countdown = controls.querySelector('[data-session-countdown]');
    const extend = controls.querySelector('[data-session-extend]');
    const error = controls.querySelector('[data-session-error]');
    const announcement = controls.querySelector('[data-session-announcement]');
    const unconfirmed = controls.querySelector('[data-session-unconfirmed]');
    const expired = controls.querySelector('[data-session-expired]');
    let timing;
    let timer;
    let inFlight;
    let previousFocus;
    let concealedFocus;
    let originalTitle;
    let checkedExpiry = false;
    let finished = false;

    function remaining() {
        if (!timing) return null;
        // A forward wall-clock jump can trigger a recheck. A backward jump
        // cannot grant time. Lifecycle events also recheck after resuming.
        const elapsed = Math.max(performance.now() - timing.monotonic, Date.now() - timing.wall);
        return Math.max(0, timing.budget - elapsed);
    }

    function showWarning() {
        if (warning.hidden && unconfirmed.hidden && !document.hidden) {
            previousFocus = concealedFocus ?? document.activeElement;
            warning.hidden = false;
            warning.focus();
        }
    }

    function concealContent() {
        if (!content.hidden && content.contains(document.activeElement)) {
            concealedFocus = document.activeElement;
        }
        content.hidden = true;
    }

    function revealContent() {
        const restore = unconfirmed.contains(document.activeElement) || document.activeElement === document.body;
        unconfirmed.hidden = true;
        if (originalTitle !== undefined) {
            document.title = originalTitle;
            originalTitle = undefined;
        }
        content.hidden = false;
        if (restore && concealedFocus?.isConnected) {
            concealedFocus.focus({ preventScroll: true });
        }
        concealedFocus = null;
    }

    function clearWarning(restoreFocus) {
        const focusIsInWarning = warning.contains(document.activeElement);
        warning.hidden = true;
        error.textContent = '';
        if (restoreFocus && focusIsInWarning) {
            const target = previousFocus?.isConnected && previousFocus !== document.body
                ? previousFocus : document.getElementById('main-content');
            target?.focus();
        }
    }

    function cancelCheck() {
        inFlight?.controller.abort();
        inFlight = null;
        extend.removeAttribute('aria-disabled');
    }

    function finish() {
        finished = true;
        clearTimeout(timer);
        cancelCheck();
        clearWarning(false);
        content.hidden = true;
        content.replaceChildren();
        unconfirmed.hidden = true;
        controls.removeAttribute('data-page-token');
        expired.hidden = false;
        document.title = 'Sign in again | SitePulse';
        if (!document.hidden) expired.focus();
        announcement.textContent = 'Your session ended. Sign in again to continue.';
        channel?.close();
    }

    function displayTime(left) {
        if (left === null || left === 0) {
            countdown.textContent = 'Session time could not be confirmed.';
        } else {
            const seconds = Math.ceil(left / 1000);
            const minutes = Math.floor(seconds / 60);
            countdown.textContent = minutes > 0
                ? `${minutes} min ${seconds % 60} sec remaining` : `${seconds} seconds remaining`;
        }
    }

    function tick() {
        clearTimeout(timer);
        if (finished || document.hidden) return;
        const left = remaining();
        if (left === null) return;

        if (left === 0) {
            concealContent();
            displayTime(left);
            if (!checkedExpiry && !inFlight) {
                checkedExpiry = true;
                void check('status');
            }
            return;
        }

        if (left <= timing.warning) {
            showWarning();
            displayTime(left);
        }

        const next = left <= timing.warning ? left : left - timing.warning;
        const delay = Math.min(1000, Math.max(50, next));
        const wall = Date.now();
        const monotonic = performance.now();
        timer = setTimeout(() => {
            if (Math.abs(Date.now() - wall - delay) > 5000 || performance.now() - monotonic > delay + 5000) {
                revalidate();
            }
            tick();
        }, delay);
    }

    async function check(action) {
        if (finished || (inFlight && (action !== 'extend' || inFlight.action === 'extend'))) return;
        inFlight?.controller.abort();
        const operation = { action, controller: new AbortController() };
        inFlight = operation;
        const isExtension = action === 'extend';
        const started = performance.now();
        const timeout = setTimeout(() => operation.controller.abort(), 8000);

        if (isExtension) {
            extend.setAttribute('aria-disabled', 'true');
            error.textContent = '';
            announcement.textContent = 'Checking your session.';
        }

        try {
            const response = await fetch(isExtension ? controls.dataset.extendUrl : controls.dataset.statusUrl, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                redirect: 'error',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': controls.dataset.pageToken },
                signal: operation.controller.signal,
            });
            if (inFlight !== operation) return;
            if ([401, 403, 419].includes(response.status)) {
                finish();
                return;
            }
            if (!response.ok) throw new Error('Timing unavailable');

            const result = await response.json();
            if (inFlight !== operation) return;
            if (!Number.isSafeInteger(result.remaining_seconds) || result.remaining_seconds <= 0
                || !Number.isSafeInteger(result.warning_seconds) || result.warning_seconds < 20) {
                throw new Error('Invalid timing response');
            }
            const budget = Math.max(0, result.remaining_seconds * 1000 - (performance.now() - started));
            timing = { budget, warning: result.warning_seconds * 1000, monotonic: performance.now(), wall: Date.now() };
            if (budget > 0 && !document.hidden) {
                checkedExpiry = false;
                revealContent();
            }

            error.textContent = '';
            if (budget > timing.warning) clearWarning(true);
            if (isExtension && budget > 0) {
                announcement.textContent = 'Session extended. You can continue working.';
                channel?.postMessage('activity');
            }
        } catch {
            if (inFlight !== operation) return;
            if (isExtension && !content.hidden) {
                showWarning();
                displayTime(remaining());
                error.textContent = 'Could not confirm the extension. Check your connection and try Stay signed in again.';
            } else {
                concealContent();
                clearWarning(false);
                if (unconfirmed.hidden) {
                    originalTitle ??= document.title;
                    document.title = 'Check your session | SitePulse';
                    unconfirmed.hidden = false;
                    if (!document.hidden) unconfirmed.focus();
                    announcement.textContent = 'Your session could not be verified.';
                }
            }
        } finally {
            clearTimeout(timeout);
            if (inFlight === operation) {
                inFlight = null;
                if (isExtension) extend.removeAttribute('aria-disabled');
                tick();
            }
        }
    }

    function synchronize() {
        if (!document.hidden) {
            tick();
            void check('status');
        }
    }

    function revalidate() {
        if (finished || document.hidden) return;
        concealContent();
        if (inFlight?.action === 'extend') cancelCheck();
        void check('status');
    }

    extend.addEventListener('click', () => void check('extend'));
    controls.querySelector('[data-session-retry]').addEventListener('click', revalidate);
    channel?.addEventListener('message', ({ data }) => {
        if (finished) return;
        if (data === 'signed-out' || data === 'signed-in') {
            concealContent();
            cancelCheck();
            void check('status');
        }
        if (data === 'activity' && inFlight?.action !== 'extend') {
            cancelCheck();
            synchronize();
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (finished) return;
        if (document.hidden) {
            concealContent();
            clearTimeout(timer);
            cancelCheck();
        } else {
            revalidate();
        }
    });
    window.addEventListener('focus', revalidate);
    window.addEventListener('online', revalidate);
    window.addEventListener('pagehide', (event) => {
        if (!event.persisted || finished) return;
        concealContent();
        clearWarning(false);
        clearTimeout(timer);
        cancelCheck();
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) revalidate();
    });

    synchronize();
    channel?.postMessage(controls.hasAttribute('data-session-started') ? 'signed-in' : 'activity');
}
