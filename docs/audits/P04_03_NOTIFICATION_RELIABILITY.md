# P04-03 Notification Reliability

- **Status** In review
- **Date** 2026-11-28
- **Base** `ce41409203e0547b7c6811f7f207988d55a8a58d`
- **Authorization** The maintainer accepted P04-02 at `9cd9c71c3913bc3bb85434e7919165508a28d16c`, authorized its squash merge, and approved P04-03 and the [ADR-0004 amendment](../decisions/ADR-0004-incident-state-and-alerts.md).

## Delivery contract

An eligible incident produces one durable outage event and one durable recovery event. A TLS event uses monitor ID, warning cycle and expiry. Monitor state and outbox events are persisted atomically. Unique keys, the monitoring state machine, the HTTP probe, 30-day history retention and the approved Phase 02 storage variance are preserved. SMTP runs only in the independent opt-in dispatcher.

The dispatcher accepts the configured SMTP and SMTPS forms under `MAIL_MAILER=smtp`. The resolved Symfony socket uses 1–5 seconds of inactivity timeout after Laravel merges `MAIL_URL`. Missing or invalid timeout values use five seconds. Integral values are clamped at both ends. Cached configuration uses the same resolution. Laravel's development log and array transports are available to the framework. Alert dispatch with these transports, alternate providers or invalid SMTP configuration exits with a normalized configuration error before claiming an event.

Claims use an execution lock, a monotonic deadline and an attempt count. The default is three total claims, with backoff of 60 and 120 seconds. The operator-configurable bounds are 1–10 total claims, 5–3,600 seconds for the base backoff and 15–3,600 seconds for stale-claim expiry. Structured Symfony SMTP reply exceptions supply 4xx (retryable) and 5xx (terminal) evidence. Generic transport failures, lost acknowledgements and unrecognized errors are unconfirmed outcomes and retry within the bound. A terminal failed row has no retry timestamp. Increasing the configured limit does not reopen it. [SMTP response and acknowledgement semantics](https://www.rfc-editor.org/rfc/rfc5321.html#section-4.2)

SitePulse records acceptance only on a successful SMTP acknowledgement followed by a fenced database write. A lost final response or database failure after acceptance leaves an uncertain result. A stale claim can be reclaimed and a provider may accept the event again. Unconfirmed exhaustion remains ambiguous. The first positive SMTP response after DATA establishes acceptance by that server. Inbox delivery is outside this evidence.

The default claim expiry is 60 seconds and the execution lock TTL is 300 seconds. The dispatcher deadline prevents new claims after its budget. SMTP may span multiple socket operations and DNS, and currently cannot be interrupted by the deadline, lock expiry or claim fence. Token and version checks prevent stale database writes. They cannot cancel an in-flight send.

## Recipients and TLS freshness

The current authorized monitor owner's validated address supplies the envelope recipient. An eligible changed owner address can receive incident events. TLS warnings also require the queued address to match the current owner. Account authorization and mailbox control are separate. Global Laravel recipient overrides are rejected.

Before submitting a queued or due retryable TLS warning, the dispatcher reads current monitor and owner state. The origin must still be active HTTPS. The queued expiry must match both the stored verified expiry and the warned expiry, the existing event key must match the current warning cycle, and the expiry must qualify for the current warning window. A URL edit resets TLS telemetry and advances the cycle. An outside-window renewal rearms the cycle, while an in-window replacement makes the old expiry ineligible. A missing observation preserves the last verified values. Deleting a monitor cascades to the outbox. Lost ownership, a changed TLS recipient and superseded warnings end without an acceptance marker or another retry. A state change after the final read can still race with SMTP.

Diagnostic records use safe outcome text and numeric IDs. They exclude provider reply text, credentials, DSNs, transcripts and recipient addresses. Subject line controls are normalized. Alert views escape monitor names and incident reasons. URL display parses first and bounds the result after stripping userinfo, query and fragment data.

## Controlled verification

The [loopback SMTP worker](../../tests/Support/smtp-fixture-worker.php) negotiates only on an ephemeral `127.0.0.1` port, uses synthetic addresses, and records protocol milestones without envelope or message contents. Production mail services and credentials were outside the fixtures.

| Scenario | Fixture and evidence |
|---|---|
| Acceptance | Real SMTP exchange with positive final DATA reply and a confirmed outbox write. |
| Temporary and permanent rejection | Real 451 and 550 RCPT replies. Only 451 yields a due retry. Reply canaries are absent from persisted and logged outcomes. |
| Before-acceptance failure and inactivity | Real loopback refusal, disconnect before greeting, and a server withholding its greeting until the client closes. Generic connection errors are also exercised synthetically. |
| Ambiguous acceptance | Real disconnect after complete DATA with no final reply. The event remains retryable. |
| Acceptance before database acknowledgement | Real positive SMTP reply with an injected database write failure. The stale claim survives and a later dispatcher can obtain a second acceptance. |
| Restart, exhaustion and stale final claim | Synthetic time, stale database rows, and accepted/error transport mocks. Verify 60/120-second retry timing, no terminal replay and ambiguous final reconciliation. |
| Concurrent dispatchers and fencing | Existing deterministic interleavings with mock transport. A replacement worker can take an expired claim and a stale worker's completion or failure cannot overwrite it. |
| Stale TLS suppression | Real persistence via synthetic probe results. Includes inside and outside renewal, missing metadata, URL reset, disabled monitor, changed mailbox and monitor deletion. |
| Current recipient and rendering | Positive and ineligible owner cases, invalid address and header controls, escaped HTML, bounded output, stripped URL secrets, and an ignored stored incident recipient override. |
| Invalid resolved mailer | Real Laravel mail manager construction and cached configuration. Tests reject non-SMTP providers, malformed DSNs and driver replacement before claiming. |
| Probe independence | Existing scripted HTTP/state fixtures assert zero mail activity during monitoring. |

## Local verification

| Check | Result |
|---|---|
| Focused incident, notification concurrency and SMTP contract suites | 69 tests passed, 527 assertions. |
| Complete PHP suite | 421 tests passed, 2,779 assertions. |
| Composer strict validation, locked platform requirements and locked audit | Passed on PHP 8.4.28. The audit reported zero known advisories. |
| Pint and Git whitespace checks | Passed. |
| Locked npm install and production build | Passed, zero reported npm vulnerabilities and 61 Vite modules built. The existing `esbuild@0.28.2` postinstall policy warning remained. |
| Complete Chromium suite | 17 tests passed in 3.7 minutes on rerun. The initial pass had 16 successes and one Windows PHP fixture spawn error. |

The draft PR records exact-head GitHub Actions evidence.

## Closeout correction

The P04-03 closeout found that Laravel forwarded a resolved `verify_peer=false` option to Symfony. A construction-only loopback probe showed that the SMTP socket then disabled both certificate and hostname verification, including under implicit TLS and required STARTTLS. The corrected mail manager rejects the resolved option before constructing the transport or claiming an event. Regression cases cover both schemes, malformed values, direct configuration and cached configuration with synthetic DSN credentials. The broader policy for requiring encryption on every SMTP connection remains a separate decision. The [production mail configuration](../HOSTING_REQUIREMENTS.md#37-email-delivery-requirements) gives the encrypted configuration choices.

Five new regression cases failed against the original implementation. After the correction, the focused SMTP, notification concurrency and incident suites passed 74 tests with 550 assertions. Pint, Git whitespace checks and Composer validation, locked platform requirements and advisory audit passed. The advisory audit reported zero known advisories. This correction needs fresh exact-head CI and renewed merge authorization.

## Acceptance prerequisites

Review this evidence, the exact-head PHP 8.3 and 8.4 SQLite and MySQL 8.0 results, and the Chromium check before authorizing a merge. P04-04 requires a separate authorization and retains the complete security evidence, authentication/rate-limit review and FR-5/FR-6 reconciliation. The Phase 05 manual accessibility release gate remains open.

The maintainer subsequently authorized P04-03 closeout, which completed through PR #18. The later requirement for authenticated TLS and its verification are recorded in the [Phase 04 final acceptance audit](PHASE_04_FINAL_ACCEPTANCE.md).
