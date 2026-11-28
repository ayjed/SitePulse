# Phase 04 final acceptance audit

- **Date** 2026-11-28
- **Status** APPROVED by @ayjed on 2026-11-28, effective upon verified merge of PR #19 at `105f94f04a58592af97bd6203b2aad12432c130a`.
- **Branch** `audit/phase-04-final-acceptance`
- **Baseline** `9c2dadeb4c7bbe1d9e6b5f60e29ddb4e5a89fe1d` on `main` after PR #18
- **Recommendation** GO for maintainer review and acceptance of Phase 04 after reviewing exact-head CI. Release readiness remains conditional on installation and hosting verification and the open Phase 05 accessibility gate.

## 1. Scope and baseline

PR #18 closed P04-03 by squash-merge at the baseline SHA. The authorized replacement `a54f881a83d8d182c882e9c3e21a8e2bf1307c4a` targeted `ce41409203e0547b7c6811f7f207988d55a8a58d`. Run [46169341112](https://github.com/ayjed/SitePulse/actions/runs/46169341112) passed the four checks required by ruleset `28256290`. The fetched merge has the authorized replacement tree and expected parent. Local main was fast-forwarded from that parent.

Before the merge, an actual Laravel-to-Symfony construction matrix exercised 56 combinations across SMTP and SMTPS. It included omitted-equivalent null, empty, boolean, integer, float, string and malformed array values. The application accepted all 22 combinations that preserved Symfony's certificate and hostname verification and rejected all 34 combinations that disabled it. The targeted Pest run passed six tests and 24 assertions, including the five replacement regressions. This tested resolved options without opening a socket. [P04-03 closeout](P04_03_NOTIFICATION_RELIABILITY.md#closeout-correction)

| Task | Evidence | Disposition |
|---|---|---|
| P04-01 | Requirements, verification gaps and decisions reconciled under PR #16 at `44f9d5132257a9269f216de1b9386defcf2de0db`. [Audit](P04_01_REQUIREMENTS_RECONCILIATION.md) | Closed |
| P04-02 | Configured-origin attribution and controlled HTTP/TLS cases under PR #17 at `ce41409203e0547b7c6811f7f207988d55a8a58d`. [Audit](P04_02_TLS_VERIFICATION.md) | Closed |
| P04-03 | Durable notification events, timeout, bounded retries, claim fencing, recipient and stale TLS handling. [Audit](P04_03_NOTIFICATION_RELIABILITY.md) | Closed through PR #18 |
| P04-04 | Authenticated SMTP required, command database diagnostics normalized, application and transport controls reverified. | Approved after verified PR #19 merge |

## 2. Requirements traceability

| Requirement | Implementation and verified evidence |
|---|---|
| FR-1 — Single owner | CLI provisioning, single-owner invariant, generic failures, per-IP throttling, cookie policy, session rotation and CSRF. [Authentication tests](../../tests/Feature/OwnerAuthenticationTest.php) |
| FR-2 — Monitor CRUD and access | Owner-gated routes and per-monitor policy, mass-assignment protection, URL validation, pause/resume and deletion confirmation. CRUD and dashboard reads perform no outbound probe. [CRUD tests](../../tests/Feature/MonitorCrudTest.php) · [Browser tests](../../tests/browser/site.spec.mjs) |
| FR-3 — HTTP engine | Canonical URL/IP policy, DNS and peer checks, cURL pinning, proxy isolation, bounded redirects and transfer, normalized check outcomes and independent scheduling. [Security suites](../../tests/Security) · [Real cURL suite](../../tests/Integration/SafeHttpCurlIntegrationTest.php) |
| FR-4 — Incident transitions | Existing two-failure confirmation and two-success recovery, flapping suppression, durable unique incident events and atomic persistence. [Lifecycle tests](../../tests/Feature/IncidentLifecycleAndAlertsTest.php) |
| FR-5 — TLS warning | Configured HTTPS leaf, peer and hostname checks, inclusive UTC warning threshold, stale observation handling and renewal cycle. [ADR-0006](../decisions/ADR-0006-tls-origin-verification.md) · [TLS verification](P04_02_TLS_VERIFICATION.md) |
| FR-6 — Alerts | Authenticated SMTP, resolved 1–5 second socket inactivity timeout, current eligible recipient, durable outbox, bounded attempts and fenced outcomes. [ADR-0004](../decisions/ADR-0004-incident-state-and-alerts.md) · [Encrypted SMTP tests](../../tests/Feature/NotificationSmtpContractTest.php) |
| FR-7 — Dashboard | Owner authorization, Livewire reauthorization and locked state, bounded pagination, signed detail cursors, escaped views and private/no-store responses. Automated browser regressions pass. The full accessibility gate remains open. [Phase 03 amendment](../decisions/ADR-0005-phase-03-accessibility-release-gate.md) |
| FR-8 — Storage | SQLite WAL and MySQL 8.0 support, opt-in pruning, default 30-day raw history retention. The accepted 68.92 MiB SQLite WAL footprint for 432,000 checks remains historical evidence. [Phase 02 decision](PHASE_02_FINAL_ACCEPTANCE.md#13-final-maintainer-decision-2026-11-28) |

## 3. HTTPS and SSRF verification

Production cURL verifies the peer certificate and hostname on each HTTPS hop. It pins the vetted DNS answer, compares the connected peer, disables proxies and traverses redirects explicitly. Single and batched probes use the initial configured HTTPS leaf for TLS expiry and issuer. A subsequent hop failure preserves the earlier verified observation. An HTTP origin cannot inherit a redirected HTTPS leaf. Expired, self-signed and wrong-host leaves fail as normalized TLS check errors and use the existing incident thresholds.

Certificate metadata parsing accepts bounded numeric, textual or PEM data. Missing or malformed metadata preserves the prior verified expiry, check time and warning marker. The stored UTC second boundary applies the configurable default of 14 days inclusively. Different verified expiry in the window replaces the previous warning, and renewal outside it or URL change rearms the cycle. [Origin transport](../../app/Support/SafeHttp/SafeHttpClient.php) · [Persistence](../../app/Support/Monitoring/CheckBatchPersister.php) · [P04-02 evidence](P04_02_TLS_VERIFICATION.md)

| Case | Verified control | Fixture |
|---|---|---|
| SEC-01 | IPv4 loopback blocked before DNS or HTTP setup. | URL/IP policy |
| SEC-02 | IPv6 loopback and IPv4-embedded loopback rejected. | URL/IP policy |
| SEC-03 | Private, shared, reserved, special-purpose and multicast ranges rejected. | URL/IP policy |
| SEC-04 | Cloud metadata addresses and recognized internal hostnames rejected. | URL/IP policy |
| SEC-05 | Ambiguous, encoded and noncanonical IPv4 forms rejected. | URL/IP policy |
| SEC-06 | Leading-zero IPv4 octets rejected. | URL/IP policy |
| SEC-07 | Prohibited resolved addresses blocked before connect. | DNS and socket doubles |
| SEC-08 | Mixed permitted and prohibited A/AAAA answers block the request. | DNS and socket doubles |
| SEC-09 | Redirect destinations revalidated, including cross-origin, DNS rebinding and private targets. | DNS doubles and real loopback cURL |
| SEC-10 | Loops and fourth redirect prevented, with classified failures. | DNS doubles and real loopback cURL |
| SEC-11 | Internal service ports and unapproved ports blocked. | URL/IP policy |
| SEC-12 | Unsupported schemes, invalid URLs and embedded credentials rejected. | URL/IP policy |
| SEC-13 | Proxy settings isolated, direct pinned transfer and TLS options enforced. | cURL options and controlled loopback |
| SEC-14 | Mismatched, missing and restricted peers discarded. | Socket doubles and real cURL pinning |
| SEC-15 | Hung and timed-out responses fail safely. Monotonic budgets checked between synchronous calls. | Simulated cURL errors and real delayed loopback |
| SEC-16 | Response streams capped at 512,000 bytes, with separate header bounds. | Synthetic buffer and real streamed loopback |

Covered evidence uses controlled local fixtures and DNS/socket doubles, with no public probes. Synchronous PHP DNS resolution can outlast a whole-run deadline while the resolver call is in progress. Checks at operation boundaries still enforce the remaining budget and validate all DNS answers. [SEC test files](../../tests/Security) · [Real cURL integration](../../tests/Integration/SafeHttpCurlIntegrationTest.php)

## 4. Authenticated SMTP and configuration verification

The maintainer authorized an additional policy for production. The same fail-closed rules apply across application environments. Laravel resolves the SMTP config and URL before SitePulse validates schemes and TLS settings. The factory builds a socket that uses implicit TLS or has mandatory TLS enabled. SMTP mode requires an explicit true TLS requirement. Resolved schemes must agree, and certificate verification, hostname verification and the TLS negotiation option cannot be disabled. The policy takes effect before a claim. The 1–5 second socket inactivity limit still applies after URL and config-cache precedence. [Mail manager](../../app/Support/Notifications/BoundedSmtpMailManager.php) · [Symfony Mailer 7.4 TLS options](https://symfony.com/doc/7.4/mailer.html#ensure-tls)

| Verification | Evidence |
|---|---|
| Implicit TLS with trusted, matching certificate | Actual encrypted SMTP exchange. The fixture observed a TLS handshake, encrypted envelope and final DATA acknowledgement. |
| Mandatory STARTTLS with trusted, matching certificate | Actual SMTP negotiation, then TLS and encrypted envelope, followed by final DATA acknowledgement. |
| Untrusted, hostname-mismatched and expired certificates | Actual loopback TLS attempts rejected before any SMTP envelope. The mismatch and expired certificates use the temporary trusted CA, with independent identity or lifetime failures. |
| Missing STARTTLS | Actual SMTP connected to a loopback relay without STARTTLS. The dispatcher recorded unconfirmed failure and the fixture received no envelope. |
| Plaintext, port-only inference, opportunistic SMTP, log/array, conflicting scheme sources, malformed flags and global recipient override | Construction and dispatch preflight. The outbox keeps the event pending with zero attempts and no claim token/version change. |
| URL precedence and config cache | Construction-only verification using an isolated production config cache and inherited environment changes. Timeout remains bounded and insecure or conflicting cached flags fail. |

Each actual SMTP fixture binds an ephemeral IPv4 loopback port. OpenSSL generates disposable test certificates and temporary private keys. The test client can add the fixture CA on its socket while keeping chain and hostname validation enabled. The server records milestones without storing the envelope, SMTP credentials or message content. No production relay, mailbox or credential is part of the evidence. Provider credentials and AUTH methods remain provider-specific deployment checks. [SMTP test suite](../../tests/Feature/NotificationSmtpContractTest.php)

Providers must supply implicit TLS or mandatory STARTTLS and a trusted certificate matching the configured host. Plaintext-only, opportunistic-only and invalid-certificate relays are incompatible. Retain a current PHP CA store, use an explicit provider port, rebuild configuration cache after changes, and verify the chosen submission mode in the deployment rehearsal. [Hosting requirements](../HOSTING_REQUIREMENTS.md#37-email-delivery-requirements)

## 5. Notification reliability, privacy and fencing

- Incident and TLS outbox inserts are atomic with persisted monitor state. Unique event keys reserve eligible outage/recovery events and the monitor, cycle and expiry identity for TLS.
- The default limit is three attempts with retries after 60 and 120 seconds. Configured attempts are bounded to 1–10. Structured SMTP 4xx replies retry and 5xx replies are terminal. Other provider and network errors remain ambiguous and retry within the bound. Failed rows without a retry timestamp remain terminal.
- A final positive SMTP reply establishes provider acceptance. The separate fenced database acknowledgement can fail after acceptance. A fault-injection test reproduces recovery on a later claim and a second real SMTP acknowledgement. Lost final replies and exhausted stale claims can leave the acceptance outcome unknown.
- Claim ownership uses the active status, token and version for completion and failure. Stale-final reconciliation also checks attempt count and claim age. Existing tests force stale-worker success and failure interleavings and verify that replaced claims cannot overwrite newer state.
- Dispatch uses current server-side owner eligibility and a validated address. Queued TLS warnings must also match current origin identity, warned and verified expiry, cycle and recipient. SQL test hooks verify replacement between claim and freshness read. Mailbox ownership and owner authorization remain separate.
- Provider response canaries, SMTP and DSN credentials, recipient and SQL canaries, URL userinfo/query/fragment data and acknowledgement persistence errors are covered in the lifecycle and SMTP tests. Sensitive provider data stays out of the normalized dispatcher outcomes. The CLI DB failure path returns nonzero and logs a static diagnostic.

The execution lock, selection deadline and stale claim TTL bound dispatcher coordination. They cannot cancel a send already in progress. Socket inactivity is per operation. A monitor, owner or claim may change after the final read and during SMTP. External duplicates remain possible, and inbox delivery is outside the recorded acknowledgement.

## 6. Application security and deployment safeguards

Reviewed the guest and auth route groups, the owner gate, monitor policies and Livewire update reauthorization, locked metadata and signed detail cursor scope. Reviewed logout invalidation, login session rotation, the configured five attempts per minute per IP, CSRF tokens and rejection of forged state changes, private/no-store headers, escaped display, destructive confirmation and safe error states. Existing feature and Chromium coverage passed. [Routes](../../routes/web.php) · [Middleware](../../app/Http/Middleware/ApplySecurityHeaders.php) · [Cursor validation](../../app/Support/Dashboard/DetailCursor.php)

Deployment requires an HTTPS application URL, `APP_ENV=production`, `APP_DEBUG=false`, a secure session cookie, the `public/` document root, stable application key, least-privilege database and filesystem permissions, and restricted logs and backups. Provision the owner using the CLI and keep configuration and credentials outside source control. Enable scheduling, alert delivery and pruning separately after staging verification. Use authenticated SMTP and trusted certificates before allowing external alerts.

The configuration still defaults to 30-day history retention. Monitoring, alerts, scheduled notification dispatch and pruning remain opt-in. The accepted Phase 02 variance and existing monitoring transitions are preserved. Phase 03 conditional functional approval and ADR-0005 remain effective. [Production requirements](../HOSTING_REQUIREMENTS.md) · [Mandatory accessibility gate](../phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate)

## 7. Confirmed defects and remediation

| Finding | Reproduction, impact and correction |
|---|---|
| Originally accepted SMTP certificate opt-out | On the original PR #18 head, constructed sockets had certificate and hostname verification disabled for a resolved opt-out. Five tests failed. The replacement rejected those settings, and the Stage A comparison and exact-head CI passed before merge. |
| Plaintext or opportunistic SMTP remained possible at the baseline | Symfony accepts opportunistic SMTP when mandatory TLS is off. This was the earlier documented provider policy and failed the new maintainer-approved production requirement. P04-04 validates the resolved modes before claims and tests real successful and rejected TLS exchanges. |
| Notification command leaked database diagnostics | Running the production CLI with enabled alerts, a valid encrypted SMTP config, `APP_DEBUG=false` and a synthetic missing SQLite path returned 1 and printed the path canary through the Laravel query exception. The command now handles PDO exceptions at the CLI boundary, logs a static error and preserves nonzero status. The subprocess regression checks stdout and stderr. Database acknowledgement failures retain their existing sanitized exception and stale-claim recovery. |

The earlier P04-03 Chromium run recorded 16 passes and `spawnSync php UNKNOWN` during fixture startup. Windows Code Integrity records 173292 (event 3033) and 173294 (event 3077) at 16:43:55 UTC on 2026-11-28 share one activity ID and report a signing-policy rejection when `node.exe` attempted to launch `php.exe`. That matches the failing process pair within the original run window and supports an environment-level block. The retained Playwright output has no process ID to match that invocation independently. The original rerun and the fresh two-worker acceptance run each passed all 17 tests, including the affected case. The harness and OS security policy were retained. [Historical run evidence](P04_03_NOTIFICATION_RELIABILITY.md#local-verification)

## 8. Verification and dependency review

Locked dependencies and dependency install-script policy are unchanged. The resolved Symfony Mailer is 7.4.24. Composer and npm audit results apply to the advisory databases queried during verification.

| Check | Outcome |
|---|---|
| Complete local PHP suite | 448 passed, 2,927 assertions. |
| Focused SSRF, real cURL TLS, TLS parsing, authentication, CRUD and Livewire suites | 285 passed, 1,544 assertions. |
| Focused SMTP, notification concurrency and incident suites | 96 passed, 675 assertions. |
| Pint and Git whitespace checks | Passed. |
| Composer strict validation, locked platform check and locked audit | Passed. Zero known advisories reported. |
| Locked npm install, full npm audit and production-only npm audit | Passed. Zero reported vulnerabilities. The existing `esbuild@0.28.2` install-script policy notice remained. |
| Vite production build | Passed, 61 modules transformed. |
| Local Chromium with two workers | 17 passed in 2.3 minutes. |

The first draft CI at `c75096301967fd501548921f36bbba4fd973473f` exposed two Linux fixture issues. Both PHP 8.3 jobs reported 14 failures and 434 passes when OpenSSL rejected a missing key-length default before any SMTP exchange. The fixture now supplies the existing HTTPS fixture's explicit PHP key-length option and OpenSSL default and keeps the EC curve. PHP 8.4 / SQLite recorded 447 passes and one failure because the server reported its side of a TLS handshake as active before the client closed without sending an envelope. The negative cases now assert the actual security outcome across both server-side handshake results: the client reports failure, the event remains unsent and the server sees zero envelope commands. The draft PR records replacement-head CI. [Initial CI evidence](https://github.com/ayjed/SitePulse/actions/runs/46171184678)

## 9. Acceptance and Phase 05 readiness

**GO for Phase 04 maintainer review.** The audit proposes no additional exception. Residual limits include synchronous DNS, per-operation SMTP inactivity, acceptance before acknowledgement, and races after the final recipient and monitor read. Those limits remain within the recorded transport and delivery contracts. Deployment against the selected hosting and mail provider remains a separate verification activity.

**NO-GO for public release.** The deployment rehearsal, final candidate verification and closure of the mandatory accessibility gate remain required. Phase 03 browser evidence retains its original limits. [Dependency-aware Phase 05 roadmap](../phases/PHASE_05_RELEASE.md#prepared-release-sequence)

## 10. Maintainer approval

On 2026-11-28 @ayjed accepted the verified functional, security, TLS, SMTP, notification and database results and their documented residual limits. The reviewed head was `6555c1e14a7d17aea9583cb946eeb878a67d6315`. Its three PHP jobs each passed 448 tests and 2,933 assertions, and Chromium passed 17 tests. Approval took effect at the verified squash merge. This decision introduces no new exception. The synchronous DNS limitation, SMTP inactivity semantics, uncertain acknowledgements and possible duplicate provider acceptance, in-flight state races, and deployment prerequisites remain applicable. P05-01 received separate authorization. [PR #19](https://github.com/ayjed/SitePulse/pull/19) · [CI evidence](https://github.com/ayjed/SitePulse/actions/runs/46171537838)
