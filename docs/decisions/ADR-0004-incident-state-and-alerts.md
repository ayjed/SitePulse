# ADR-0004: Incident State Machine, Flapping Mitigation, and Notification Strategy

**Status:** ACCEPTED  
**Date:** 2026-11-23  
**Deciders:** Lead Architect, Maintainer (@ayjed)

**Amended:** 2026-11-28, by maintainer authorization for P04-03 and P04-04. These amendments reconcile FR-6 with durable delivery and require authenticated SMTP transport.

## Context
A monitoring system must provide actionable, trusted alerts. If an alert fires on every temporary network blip (false positives) or floods the user's inbox with repeat emails every minute during an outage (alert fatigue), the tool loses its utility.

Furthermore, SitePulse aims to run in environments without long-running queue workers (e.g. `php artisan queue:work` daemon), relying primarily on cron. If notification dispatch blocks synchronous check loops, an unavailable SMTP server could stall health checks for other monitors.

## Options Considered

1. **Option A: Stateless immediate alerts on single check failure**
   - *Pros:* Simplest logic.
   - *Cons:* Causes alert fatigue from transient packet drops; sends an email every check interval while a site remains down.

2. **Option B: Finite State Machine with Consecutive Thresholds & Idempotency Table (Selected)**
   - *Pros:*
     - Requires $N$ consecutive failures (default: 2) before declaring an outage (`DOWN`).
     - Requires $M$ consecutive successes (default: 2) before declaring recovery (`OPERATIONAL`).
     - Incident alerts originate from confirmed state transitions.
     - Unique constraints protect durable notification event identity in `incident_notifications`.
     - The independent dispatcher keeps SMTP time outside monitor execution.
   - *Cons:*
     - Minor delay in outage confirmation (e.g., 2 minutes if check interval is 1 minute). This is an acceptable and desirable tradeoff for reliability.

## Decision
1. **Incident State Machine:**
   The monitor's lifecycle moves through 4 states:
   - `OPERATIONAL`: Monitor is healthy.
   - `PENDING_DOWN`: One failed check detected. No alert dispatched.
   - `DOWN`: Two ($N=2$) consecutive failed checks. A new `Incident` and its eligible outage event are committed together.
   - `PENDING_RECOVERY`: One successful check detected while in `DOWN` state. Site remains marked down; no alert.
   - Back to `OPERATIONAL`: Two ($M=2$) consecutive successful checks. The incident closure and its eligible recovery event are committed together.

2. **Durable events.** An eligible incident has one distinct outage event and one distinct recovery event. Verified TLS warnings use monitor ID, warning cycle and expiry. The unique outbox record and monitoring-state transition are transactional. Dispatch runs in a separate opt-in command with a claim token and monotonically increasing claim version.

3. **External delivery.** SMTP is the initial supported transport. This amendment narrows the original FR-6 provider list, which included Mailgun, Postmark and Sendmail. Their direct transports and failover are outside the initial delivery contract. Log and array remain available for development and tests. The alert dispatcher leaves events queued and signals a configuration error when a valid SMTP transport is unavailable.

4. **Retries and acknowledgement.** The default is three total claims with retries after 60 and 120 seconds. Structured SMTP 4xx replies and unconfirmed acceptance can be retried. Structured 5xx replies stop that event. Generic exceptions, including authentication exceptions without reliable SMTP reply provenance, have an unconfirmed outcome. A failed event without a retry timestamp stays terminal even if the configured attempt limit rises. Exhausted unconfirmed events can already have been accepted. A successful SMTP acknowledgement establishes provider acceptance only. A lost reply, a process exit or a failed database write after provider acceptance may result in duplicate acceptance on retry.

5. **Timeout and fencing.** The resolved SMTP stream enforces 1–5 seconds of socket inactivity after DSN precedence. The dispatcher deadline limits new claims. DNS, multiple SMTP exchanges and any call already in flight can outlive that deadline or the claim timeout. Fencing protects database writes. It cannot retract a provider submission.

6. **Recipients and stale warnings.** Resolve the current eligible owner from the monitor and validate the address server-side. Owner authorization and control of a mailbox are separate. A TLS warning must still match the monitor's HTTPS origin, warning cycle, verified expiry, current eligibility and queued owner address. Missing observations preserve the last verified state. A superseded warning ends without a retry or an acceptance marker. Monitor or owner state can change after the final read while an SMTP call is in flight.

7. **Authenticated SMTP transport.** The maintainer authorized implicit TLS with SMTPS and mandatory STARTTLS with certificate and hostname verification. SitePulse checks the resolved configuration after Laravel applies `MAIL_URL` and before claims. Unsafe verification flags, plaintext or opportunistic SMTP, and conflicting TLS declarations are rejected. The same policy applies in every application environment. Tests add a disposable CA to the loopback test socket and use normal peer verification. Providers must offer one of the supported TLS modes and a chain trusted by PHP. [P04-04 acceptance](../audits/PHASE_04_FINAL_ACCEPTANCE.md)

## Consequences
- Consecutive-check thresholds suppress transient flapping.
- Durable event uniqueness and bounded attempts are the acceptance criteria. Inbox delivery and external deduplication depend on the provider.
- Outage metrics (MTTR, duration, incident logs) are accurate and cleanly bounded.

## Decision history

The [P04-01 audit](../audits/P04_01_REQUIREMENTS_RECONCILIATION.md#notification-delivery-semantics) recorded the original exactly-two-email claim and the change-control gap. The 2026-11-28 maintainer authorization approved durable-event wording, the initial SMTP provider scope and bounded retry behavior. [P04-03 verification](../audits/P04_03_NOTIFICATION_RELIABILITY.md)

## Evidence & Verification
- Unit tests in Phase 02 and Phase 04 will simulate:
  - Alternating success/fail (flapping) verifying no alerts fire.
  - 2 consecutive failures producing one durable outage event.
  - Ongoing failures producing zero additional outage events.
  - 2 consecutive successes producing one durable recovery event with downtime duration.
