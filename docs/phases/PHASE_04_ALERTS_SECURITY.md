# Phase 04 — Alerts, TLS, and Hardening

**Status** APPROVED by @ayjed on 2026-11-28, effective at the verified squash merge of PR #19 at `105f94f04a58592af97bd6203b2aad12432c130a`. [Final acceptance evidence](../audits/PHASE_04_FINAL_ACCEPTANCE.md)

## Proposed execution sequence

The maintainer authorized P04-01 after Phase 03 conditional functional approval took effect through PR #15 at `1034bd6e936aa2a25d49b8ec4f39a19a9c820439`. PR #16 closed the [P04-01 reconciliation](../audits/P04_01_REQUIREMENTS_RECONCILIATION.md) at `44f9d5132257a9269f216de1b9386defcf2de0db`. PR #17 closed [P04-02 verification](../audits/P04_02_TLS_VERIFICATION.md) at `ce41409203e0547b7c6811f7f207988d55a8a58d` under [ADR-0006](../decisions/ADR-0006-tls-origin-verification.md). The maintainer authorized [P04-03 verification](../audits/P04_03_NOTIFICATION_RELIABILITY.md) and the [ADR-0004 amendment](../decisions/ADR-0004-incident-state-and-alerts.md) on 2026-11-28.

PR #18 closed P04-03 at `9c2dadeb4c7bbe1d9e6b5f60e29ddb4e5a89fe1d`. The maintainer authorized P04-04 and mandatory authenticated SMTP for production. The evidence covers the resolved policy, actual loopback SMTP exchanges, negative transport controls and authorization regressions. [Phase 04 final acceptance](../audits/PHASE_04_FINAL_ACCEPTANCE.md)

| Task | Depends on | Outcome |
|---|---|---|
| 04-01 — Requirements and existing engine reconciliation | Phase 03 functional closeout and maintainer authorization | Confirm FR-5 and FR-6 gaps, TLS failure semantics and the existing alert delivery contract. Obtain separate approval for architectural changes. |
| 04-02 — TLS and transport verification | 04-01 | Verify certificate threshold, expiry, renewal and negative transport behavior with controlled fixtures. |
| 04-03 — Alert delivery, deduplication and retry verification | The event contract from 04-01 and TLS evidence from 04-02 | Verify transition and renewal events, claims, retries and recipient controls. Record the SMTP acknowledgement gap. |
| 04-04 — Security and acceptance evidence | 04-02 and 04-03 | Run the security and portability suites and collect maintainer review evidence. |

## Scope
- [x] TLS expiry checks with clear failure semantics.
- [x] Email alert dispatch for eligible incidents and recoveries over authenticated SMTP.
- [x] Durable notification event deduplication, retry behavior and stale TLS warning suppression.
- [x] Full negative-path and SSRF regression tests.
- [x] Authentication, rate limit and error-reporting review.

## Exit criteria
- [x] Verify durable event uniqueness, bounded SMTP attempts, authenticated SMTP and stale-warning suppression under the maintainer-approved amendment to ADR-0004.
- [x] HTTPS expiry cases verified.
- [x] Security test plan passes on the reviewed candidate.
- [x] Maintainer approved the final evidence and recorded residual limitations.

The maintainer authorized P05-01 separately. The accessibility gate remains open under ADR-0005.
