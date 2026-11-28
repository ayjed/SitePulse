# ADR-0007: Accessible owner idle-session extension

**Decision:** Authorized by the maintainer for P05-05 remediation. Human verification remains open.

## Context

The preliminary audit reproduced a lost monitor edit after the 120-minute idle limit. The owner could neither see the limit approaching nor extend it. Laravel 13.44.1's `StartSession` normally saves session storage and emits a session cookie on every stateful request. Database `last_activity` and file modification time therefore also track incidental requests. A browser interaction alone never proves server activity. [Historical failure](../audits/P05_PRE_RELEASE_ENGINEERING_AUDIT.md) · [WCAG 2.1 SC 2.2.1](https://www.w3.org/WAI/WCAG21/Understanding/timing-adjustable.html)

## Decision

- Successful owner login issues a server-owned idle deadline in the existing Laravel session after session ID and CSRF rotation. The default is 120 minutes and there is no absolute lifetime or extension-count limit. The deadline expires at equality, and the underlying session handler may end the session earlier. Previously open sessions without the deadline require fresh sign-in after deployment.
- An explicit **Stay signed in** action renews the current session from server time. Successful, user-activated same-origin owner navigations and ordinary owner form submissions with browser user-activation metadata also reset the idle limit. Speculative requests, API or AJAX traffic, Livewire updates, passive input and timing synchronization do not. Browsers that omit Fetch Metadata can extend through the explicit action.
- Both timing routes use POST, owner authorization, Laravel request-forgery protection and a strict comparison of the page's CSRF token with the active session's token. The strict comparison covers same-origin requests that Laravel would already consider trusted. The status route reads timing without saving a session or setting cookies. A successful extension keeps the current ID and CSRF token and refreshes the Laravel session cookie. Timing responses are private and no-store, return timing values only on success and ignore client deadlines. Rate limits are 60 status checks and 30 extensions per minute per owner.
- The Laravel session lifecycle reads, handles and persists a request under a local OS lock keyed to its incoming session ID. There are at most 256 lock files, and locks release on worker exit. The short acquisition wait fails with a generic 503 while a session is busy. Keeping the lock through rotation and logout prevents another worker from saving a previously read authenticated file session after it was destroyed. Production uses database sessions. File sessions work on the supported local filesystem. The nonpersistent array driver is for in-process tests.
- Deploy on one application host with a private, writable local `storage/framework/session-locks` directory that supports `flock` for PHP web workers. Keep lock files in place while workers are running. Shared network filesystem and multi-host deployments are outside the verified design. No new migration, dependency or cache service is required. [Deployment procedure](../DEPLOYMENT.md)

## Browser behavior

The warning starts five minutes before the default deadline. In general the warning interval is the smaller of five minutes and half the configured lifetime. `SESSION_LIFETIME` is a positive whole number of minutes and has a minimum of one minute, which provides a 30-second configured warning. Malformed and nonpositive values fail configuration loading. A configuration cache holds the resolved setting until rebuilt.

The labeled nonmodal dialog receives focus, shows remaining time without a live announcement each second, and offers Stay signed in and Sign out. Successful renewal restores the prior focus and leaves the page and unsaved inputs intact. Network failures announce an error. An authoritative rejection removes the stale owner DOM and offers sign-in. Session credentials and drafts remain out of browser storage.

The client schedules locally using a conservative estimate from the server and revalidates on focus, visibility, reconnect, expiry, and back-forward cache restore. Tabs send hints through BroadcastChannel. Every status or renewal result is tied to the initiating page token and request. Sign-out and sign-in hints cancel pending responses and hide old content until a server check completes. When BroadcastChannel is unavailable or a tab is suspended, synchronization runs when the browser resumes events. System sleep, throttling, network delay or a closed browser can shorten the visible warning. The server deadline still applies. Browsers control delivery of cookie headers already issued before sign-out, but a destroyed session ID cannot restore authentication.

## Verification and acceptance

Regression coverage includes the default and alternate lifetimes, repeated renewal, unchanged database state and cookies during status, passive expiry, stale and missing CSRF tokens, logout and owner revocation, lock contention, cached file-session configuration, actual browser keyboard renewal, focus and draft preservation, a subsequent save, cross-tab sign-out, delayed replies, network failure and axe with narrow and forced-color layouts. [PHP tests](../../tests/Feature/OwnerSessionTimingTest.php) · [Browser tests](../../tests/browser/session-timing.spec.mjs)

The exact replacement and CI results belong to [draft PR #24](https://github.com/ayjed/SitePulse/pull/24). Independently verify the warning announcement, keyboard response opportunity, extension result, expiry and sign-in with the [manual procedure](../audits/P05_05_MANUAL_WALKTHROUGH.md#m8--idle-session-and-recovery). P05-05 and the release gate stay open.
