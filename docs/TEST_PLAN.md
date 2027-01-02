# Test Plan & Quality Assurance Strategy

**Status:** PROPOSED (Phase 00 Final Technical Corrections)  
**Date:** 2026-11-23  

---

## 1. Test Levels & Strategy

SitePulse employs an automated test strategy using **Pest 4.x with PHPUnit 12** (actual package resolution verified in Phase 01) to ensure deterministic behavior across health checks, state transitions, notifications, and security boundaries.

```
       ▲
      / \     E2E / Browser Smoke (Dashboard, Accessibility, Mobile)
     /---\    
    /     \   Integration & Benchmarks (Migrations, Scheduler, Batch DB, Mailer)
   /-------\  
  /         \ Security Suite (SSRF, DNS Pinning, Ambiguous IPs, Peer Verification)
 /-----------\
/             \ Unit (Canonical URL, CIDR Denylist, State Machine, Deduplication)
```

---

## 2. Test Suites & Coverage Requirements

### 2.1 Security & Network Protection Suite (Phase 02 & Phase 04 Gate)
Automated tests executed against mock sockets and DNS fakes (no live public egress required):

| ID | Test Scenario | Acceptance Criteria |
|---|---|---|
| **SEC-01** | Loopback IPv4 (`127.0.0.1`, `127.0.0.2`) | Throws `BlockedDestinationException`, 0 network packets |
| **SEC-02** | Loopback IPv6 (`[::1]`) | Throws `BlockedDestinationException`, 0 network packets |
| **SEC-03** | RFC 1918 Private Subnets (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`) | Throws `BlockedDestinationException` |
| **SEC-04** | Cloud Metadata Endpoints (`169.254.169.254`, `metadata.google.internal`) | Throws `BlockedDestinationException` |
| **SEC-05** | Ambiguous IP Literals (Dword, Hex, Octal, Mixed Radix) | Rejected during canonical URL validation |
| **SEC-06** | Ambiguous IP with Leading Zeros (`0127.0.0.1`, `127.000.000.001`) | Rejected during canonical URL validation |
| **SEC-07** | DNS Resolving to Private IP | Blocked upon DNS resolution check |
| **SEC-08** | Dual-Homed / Split DNS (Public IP + Private IP in response) | Entire request aborted if any IP is restricted |
| **SEC-09** | Redirect to Private Destination | Traversal intercepted at Hop 1, aborts before connection |
| **SEC-10** | Circular Redirect Loop | Aborts cleanly after 3 hops with `MAX_REDIRECTS_EXCEEDED` |
| **SEC-11** | Sensitive Internal Ports (SSH 22, Redis 6379, MySQL 3306, etc.) | Validation fails, 0 network packets |
| **SEC-12** | Forbidden Protocols (`file://`, `gopher://`, `ftp://`) | Validation fails, only canonical `http` and `https` allowed |
| **SEC-13** | Environment Proxy Variable Override (`http_proxy`, `ALL_PROXY`) | System proxy ignored (`CURLOPT_PROXY => ''`), direct safe socket opened |
| **SEC-14** | Connected Peer IP Mismatch (`CURLINFO_PRIMARY_IP`) | Socket connected IP does not match pinned IP; response discarded |
| **SEC-15** | Slowloris / Hung Socket (Response delay > 10s) | Terminated by `CURLOPT_TIMEOUT`, logged as `TIMEOUT` |
| **SEC-16** | Giant / Unbounded Response Body (> 500 KB) | Buffer aborted at 500 KB cap, memory usage stable |

### 2.2 Scheduler, Concurrency, and Deadline Suite (Phase 02 Gate)
- **SCHED-01 (Overlap Prevention):** When `sitepulse:check-monitors` is running, a concurrent invocation detects active lock and exits immediately with code `0`.
- **SCHED-02 (Mutex Lock Expiration TTL):** Simulate an abandoned lock past the 10-minute TTL; verify the subsequent run reclaims the lock without manual intervention.
- **SCHED-03 (Monotonic Deadline Cutoff):** Simulate slow sockets; verify that when monotonic time hits 45s, no new batches are initiated, and in-flight handles are cleanly cancelled by the 50s ceiling.
- **SCHED-04 (Partial Batch Persistence):** In a batch with 3 completed and 2 in-flight checks at cutoff, verify the 3 completed checks are committed in `DB::transaction`, while the 2 in-flight checks remain due without recording false failures.
- **SCHED-05 (Interrupted Execution Recovery):** Terminate a worker process mid-run; verify that uncompleted monitors retain due status and are prioritized on the next run using `ORDER BY (CASE WHEN last_checked_at IS NULL THEN 0 ELSE 1 END) ASC, last_checked_at ASC`.
- **SCHED-06 (Batch Persistence Benchmark):** Benchmark atomic batch-write transactions against sequential single-row writes under 50-monitor simulated load to measure disk I/O differences.

### 2.3 Database Portability Suite (Phase 01 & Phase 02 Gate)
- **DB-01 (Cross-Database Due Monitor Prioritization):** Seed database with monitors having `last_checked_at = NULL` (never checked), older timestamps, and recent timestamps. Execute selector query using `ORDER BY (CASE WHEN last_checked_at IS NULL THEN 0 ELSE 1 END) ASC, last_checked_at ASC` on both SQLite and MySQL test suites. Verify `NULL` records are returned first, followed by oldest timestamps, with zero syntax errors on both database engines.
- **DB-02 (Atomic Batch Commit & Rollback):** Verify that check results written inside `DB::transaction` either fully commit or rollback cleanly under simulated database exceptions on both SQLite and MySQL.

#### DB-03 MariaDB compatibility

Use an isolated checkout with the locked dependencies, built assets, a fresh test key and no cached configuration. **Never run these commands against a shared or live database.** The suite rebuilds the schema. Use a fresh InnoDB database named `sitepulse_test` and a `sitepulse_ci` account with privileges only on that schema. Supply its disposable password through the environment. Set `APP_ENV=testing`, `DB_CONNECTION=mariadb`, `DB_DATABASE=sitepulse_test`, `DB_USERNAME=sitepulse_ci` and either a private `DB_SOCKET` or loopback host and mapped port. Leave `DB_URL` unset. Verify the effective driver, schema and `SELECT VERSION()` before migrations.

```sh
php artisan migrate --no-interaction
php artisan migrate:rollback --no-interaction
php artisan migrate --no-interaction
php artisan db:seed --no-interaction
php vendor/bin/pest tests/Compatibility/MariaDbTest.php --fail-on-empty-test-suite
php artisan test
```

**Logical recovery regression.** After seeding and before the worker tests, run the following only in the disposable MariaDB CI container with its generated root credential. The application account remains scoped to `sitepulse_test`.

```sh
docker exec -i sitepulse-ci-db bash -s < tests/Support/mariadb-restore.sh
```

The script copies DDL and the migration ledger into a new `sp_fixture` schema, adds synthetic owner, monitor, history, incident and outbox rows and streams a single-transaction dump into a separate new `sp_restore` schema. It compares deterministic exports, checks linked rows and exercises deletion cascades on the restored copy while checking the source history survives. Existing scratch schemas cause failure. Exit traps remove only schemas created by the test. Discard the container after the job, including on interruption. This tests same-version logical recovery, not production backup storage, encryption, cross-version upgrades or recovery time.

**Forward logical recovery.** The MariaDB jobs also test 10.11 to 11.4, 11.4 to 11.8 and 11.8 to 12.3. To reproduce, run the matching source job in [CI](../.github/workflows/ci.yml) through the isolated restore step. The source version is checked before migration. The target uses a separate disposable container with no network, no published ports and a fresh masked password. The import verifies its server series. The stream starts with the source SHA-256 digest and migration count, followed by SQL. Never pipe this test stream directly into a database client.

Compare the ordered table inventory and UTC rows of all six populated tables, including the migration ledger. The target must also pass the linked-row and cascade checks. Full dump byte comparisons remain specific to same-version tests because server DDL formatting can change. This covers adjacent forward logical transfers only. It does not certify downgrades, skipped series, in-place upgrades or production recovery.

Rollback must leave no applied migrations or monitor and session tables. Seeding creates no users. The explicit compatibility file runs outside the transaction-wrapped suites so a second connection can see committed rows. It requires two distinct database connection IDs at the candidate selection barrier, one conditional claim and one fake mail acknowledgement per race, including reclamation of an expired lease. Process-local cache stores expose the database race. This does not guarantee exactly-once SMTP delivery. Verify unique open incidents, unique notification types per incident and session read and invalidation after reconnecting.

Run DB-01 and DB-02 through the full suite, including monitor history, pruning, incident transitions, notification fencing and owner sessions. Retain the existing MySQL 8.0 and SQLite jobs. Record exact versions and counts separately from hosted deployment evidence.

### 2.3 Incident State Machine & Notification Suite (Phase 02 & Phase 04 Gate)
- **STATE-01 (Flapping Suppression):** Alternating success $\to$ failure $\to$ success clears transient `PENDING_DOWN` back to `OPERATIONAL` with 0 incidents created and 0 alert emails sent.
- **STATE-02 (Outage Confirmation).** Two consecutive failures reach `DOWN` and persist one incident and one eligible outage event.
- **STATE-03 (Prolonged Outage & Relapse Deduplication).** Ongoing failures and flapping relapses keep the same incident open with zero duplicate durable events.
- **STATE-04 (Recovery Confirmation).** Two consecutive successes reach `OPERATIONAL`, close the incident with `duration_seconds` and persist one eligible recovery event.
- **STATE-05 (Idempotency Record):** Database unique constraints on `incidents(open_monitor_id)` and `incident_notifications(event_key)` + `(incident_id, type)` enforce single-open-incident and at-most-once alert event records across SQLite and MySQL while permitting historical resolved incidents and repeatable `NULL`-incident TLS warning cycles.

### 2.4 Browser Smoke & Accessibility Suite (Phase 03 Gate)
- **UI-01 (Monitor CRUD):** Add, view, edit, pause, resume, delete monitor via web dashboard.
- **UI-02 (Keyboard Accessibility):** Verify full keyboard tab navigation across all interactive controls.
- **UI-03 (WCAG 2.1 AA Contrast):** Status badges must use high-contrast colors and distinct shape/text labels.
- **UI-04 (Mobile Responsive):** Dashboard layout renders cleanly on viewport width $\le 375\text{px}$.

---

[Browser verification instructions and accessibility matrix](audits/P03_04_ACCESSIBILITY.md) cover UI-01 through UI-04 with the isolated Chromium suite and the manual reviewer checklist.

The [Phase 03 final acceptance audit](audits/PHASE_03_FINAL_ACCEPTANCE.md) records the refreshed run results, native incident table coverage, and remaining manual accessibility evidence. A passing Chromium workflow and zero axe violations do not establish full WCAG 2.1 AA conformance.

### Phase 05 accessibility release verification

Use the exact release candidate and a synthetic owner fixture. Record the candidate SHA, OS, browsers, assistive technologies and versions, viewport, zoom, theme, tester and date. Keep historical P03-04 and P03-05 evidence linked. [Fixture instructions](audits/P03_04_ACCESSIBILITY.md#run-locally) · [Exact deferred scope](decisions/ADR-0005-phase-03-accessibility-release-gate.md#exact-deferred-scope)

1. Build from the lockfile and run `npm run test:browser` using the fixture instructions. Save the test and axe results. Verify all four CI jobs on the candidate.
2. Independently use Tab, Shift+Tab, Enter, Space and arrow keys through sign-in, dashboard, monitor list and forms, detail, chart disclosure, history controls, confirmation and sign-out. Check focus order and visibility, ability to bypass content, local table scrolling, and focus after updates, errors and cancellation.
3. Use a real screen reader with an appropriate browser, such as NVDA with Firefox or Narrator with Edge. Record spoken output for status and validation messages, delayed loading, errors and recovery. Navigate headings, chart summary and equivalent data, and table headers and cells. Add combinations for supported workflows wherever behavior differs or coverage remains incomplete.
4. Review remaining applicable non-text contrast and focus states in both themes and in OS forced-colors mode. Use native browser zoom at 200% and confirm 320 CSS px equivalent reflow at 400% from 1280 CSS px, including intentional local data-table scrolling. Apply WCAG text spacing overrides (1.5 line height, 2em paragraph spacing, 0.12em letter spacing and 0.16em word spacing) and check clipping, overlap and functionality.
5. Document every applicable A/AA criterion against whole pages and complete processes, including success, empty, loading and error states. For each, record steps, expected and observed results, and evidence. Record inapplicability with rationale and keep every failed or unverified applicable criterion open.
6. Link fixes and rerun affected checks on the corrected candidate. Keep the automated suite intact. The maintainer reviews the evidence and explicitly closes the [release gate](phases/PHASE_05_RELEASE.md#mandatory-accessibility-release-gate) before public release approval. See the pre-execution manual checklist in [P05-05 accessibility plan](audits/P05_05_ACCESSIBILITY_PLAN.md).

---

### P04-02 TLS contract regression

Run the metadata unit cases, SafeHttp security and loopback integration suites, and incident and notification feature cases. Verify initial-origin attribution, destination rejection and bounded transport, the configurable UTC second boundary, and renewal deduplication. Generated test certificates use an isolated CA, a trusted expired leaf, and separate trust and hostname rejection cases. [P04-02 verification matrix](audits/P04_02_TLS_VERIFICATION.md)

### P04-03 notification reliability

Run `php artisan test tests/Feature/IncidentLifecycleAndAlertsTest.php tests/Feature/NotificationDispatchConcurrencyTest.php tests/Feature/NotificationSmtpContractTest.php` and the complete suite. The SMTP PHP worker binds to an ephemeral IPv4 loopback port. It emits only protocol milestones and uses synthetic data. Transport tests cover final acknowledgement, 4xx and 5xx replies, inactivity and disconnects. The database-failure fixture proves recovery after an acknowledged exchange. Synthetic cases cover retry exhaustion, stale claims, fencing, origin freshness and recipient authorization. Both database families must pass CI. [P04-03 verification matrix](audits/P04_03_NOTIFICATION_RELIABILITY.md)

### P04-04 final acceptance

Run SEC-01 through SEC-16, real cURL integration, the incident, notification and encrypted SMTP suites, and the owner authentication, CRUD, Livewire and Chromium suites. SMTP tests construct the resolved mailer with cached configuration and check that unsafe configurations leave claims untouched. Actual loopback exchanges cover trusted implicit TLS and mandatory STARTTLS, untrusted, expired and hostname-mismatched certificates, and a server without STARTTLS. Per-socket trust uses a disposable test CA. The fixtures record protocol milestones and discard all message and envelope content. Test the production CLI failure path with a synthetic database configuration canary. Run Composer and both scopes of npm advisory checks against locked dependencies. [Acceptance matrix and reproduction](audits/PHASE_04_FINAL_ACCEPTANCE.md)

---

### Owner idle-session timing

Run `php artisan test tests/Feature/OwnerSessionTimingTest.php` on SQLite and through the MySQL CI job, and `npm run test:browser -- tests/browser/session-timing.spec.mjs` against the built assets. The PHP suite freezes server time and exercises real database sessions, enforcement at the deadline, independent lock contention and strict CSRF matching. The browser suite uses isolated, cached file-session configuration with a one-minute lifetime. It checks keyboard, focus, draft preservation, real expiry, network failure, concurrent tabs and axe. [ADR-0007](decisions/ADR-0007-owner-idle-session-extension.md) · [Independent manual M8](audits/P05_05_MANUAL_WALKTHROUGH.md#m8--idle-session-and-recovery)

The late session review adds same-origin page-token regressions for monitor mutations, logout and Livewire, and verifies status leaves unrelated expired rows untouched. Chromium simulates a failed return from the browser's back-forward cache and checks content concealment, retry and focus restoration. Verify the real browser lifecycle and assistive-technology behavior in M8.

## 3. Evidence Protocol

| Date | Commit / Branch | Test Command | Result | Evidence Notes |
|---|---|---|---|---|
| 2026-11-24 | `fix/phase-01-foundation-remediation` (PHP 8.4.28 / Windows host) | `php vendor/bin/pest` / `php artisan test` | PASS (29 passed, 190 assertions) | Baseline, genuine Artisan/Encrypter tests, multiline `.env` preservation, atomic write & secret-canary non-leakage on PHP 8.4.28 + SQLite |
| 2026-11-24 | `c67086960bf0ee28efb8b5508b093bb7d75db9f8` (`fix/phase-01-foundation-remediation`, PR #1 prior run) | GitHub Actions `ci.yml` (`45505787002` `pull_request`, `45505776723` `push`) | CI Jobs PASS; Rejected in Codex PR #1 audit | `PHP 8.3`, `PHP 8.4`, `MySQL 8.0` passed (`29 passed, 190 assertions`), but Codex found 3 merge blockers (`config:cache` `.env` mutation, Windows `tempnam()` `.en*.tmp` non-ignored temp filenames, and `services.mysql` credential exposure in logs) |
| 2026-11-25 | `2e44c397c55064d7c7195fd40073a1ff83ef1407` (`fix/phase-01-foundation-remediation`, PR #1 prior run) | `php artisan test`, `php vendor/bin/pint --test`, GitHub Actions `ci.yml` (`45510794534` `pull_request`, `45510786337` `push`) | CI Jobs PASS (`32 passed, 231 assertions`); Rejected in Codex PR #1 audit | `PHP 8.3`, `PHP 8.4`, and `MySQL 8.0` passed with masked disposable DB credentials, but Codex reproduced unverified rollback claiming success when `.env` restoration failed and `.env.testing` / `APP_ENV=testing` key mismatch when updating `.env` |
| 2026-11-25 | `1feac7eefba4eec82e6cc821f4e95d5c271f7d0a` (`fix/phase-01-foundation-remediation`, PR #1 prior run) | `php vendor/bin/pint --test`, `php artisan test`, GitHub Actions `ci.yml` (`45514246143` `pull_request`, `45514235856` `push`) | CI Jobs PASS (`38 passed, 320 assertions`); Rejected in Codex PR #1 audit | `PHP 8.3`, `PHP 8.4`, and `MySQL 8.0` passed with `0` skipped tests, but Codex reproduced `APP_CONFIG_CACHE` declared inside `.env` bypassing default `bootstrap/cache/config.php` detection |
| 2026-11-25 | `1603b15abb028a0092385b33efb070adb8932da1` (`fix/phase-01-foundation-remediation`, PHP 8.4.28 / Windows host) | `php vendor/bin/pint --test`, `composer validate --strict`, `composer audit`, `php artisan test`, `verifyApplicationEncryption`, `composer run setup` x2, `npm ci && npm run build`, Codex custom-cache repro check | PASS (41 passed, 380 assertions; Pint 29 files) | Local verification of `.env` & process `APP_CONFIG_CACHE` detection across blank, matching, mismatched & uncached states, unsafe cache path rejection (`..`, `phar://`, empty/whitespace, symlinks), space/`!` Windows paths, SQLite WAL (`5000ms`), and Vite build |
| 2026-11-25 | `1603b15abb028a0092385b33efb070adb8932da1` (`fix/phase-01-foundation-remediation`, PR #1 CI runs) | GitHub Actions `ci.yml` (`45518735867` `pull_request`, `45518727520` `push`) | PASS (all 6 jobs passed; 41 tests, 386 assertions per job) | Both PR run `45518735867` (3/3 jobs) and push run `45518727520` (3/3 jobs) passed across `PHP 8.3 / SQLite`, `PHP 8.4 / SQLite`, and `PHP 8.3 / MySQL 8.0` (including symlink `.env`/`APP_CONFIG_CACHE` checks and zero unmasked MySQL credentials); independent source review confirmed no remaining merge blockers |
| 2026-11-27 | `d4aaf37c20561e93364c52673af3973c4730e0c2` (`fix/phase-01-foundation-remediation`, PR #1 doc-sync CI) | GitHub Actions `ci.yml` (`46026063547` `pull_request`, `46026055330` `push`) | FAIL (SQLite `composer audit`); PASS (`MySQL 8.0`) | `composer audit --no-interaction` failed on 5 newly published Symfony advisories (`CVE-2026-133743`, `CVE-2026-133751`, `CVE-2026-133755`, `CVE-2026-133746`, `CVE-2026-133754`); blocked merge safely per policy |
| 2026-11-27 | `c6157758d494bfd23f0129fde26e4a3693c982bf` -> `d3d7ffcbe8f7e5b1f0a172c5c35357d51770842b` (PR #1 merge to `main`) | GitHub Actions `ci.yml` (`46041927707`, `46041923653`, `46042368731`) | PASS (all jobs passed) | Patched `symfony/http-kernel`, `symfony/mailer`, `symfony/routing` to `v7.4.24`/`v7.4.25` in `c615775`; PR #1 (`https://github.com/ayjed/SitePulse/pull/1`) merged into `main` at `d3d7ffcbe8f7e5b1f0a172c5c35357d51770842b` (`46042368731` PASS) |
| 2026-11-27 | `08b0212637a291adebffa00b46b1d441109950d9` (inadvertent direct `main` push baseline) | GitHub Actions `ci.yml` (`46044416132` `push` to `main`) | PASS (`3/3` jobs; 63 passed, 555 assertions) | Owner-authentication baseline (`20` files) passed CI directly on `main` (`PHP 8.3 / SQLite`, `PHP 8.4 / SQLite`, `PHP 8.3 / MySQL 8.0`), later reverted on `main` by `5b1162b8c6465607b1495df3a82e794f0804c035`; recovered into review branch `feat/phase-01-owner-authentication-reviewed` without rewriting `main` |
| 2026-11-27 | `feat/phase-01-owner-authentication-reviewed` (local Windows PHP 8.4.28 host verification after retrospective security fixes) | `composer validate --strict`, `composer audit --locked`, `composer check-platform-reqs --lock`, `php vendor/bin/pint --test`, `php artisan test`, `npm ci && npm run build` | PASS (`65 passed, 586 assertions`; Pint `38 files`; `0` advisories) | Covers `FoundationRemediationTest` + `OwnerAuthenticationTest` including malformed/array `/login` rate-limiting, `old('email')` type safety, `config:cache` & empty `SESSION_SECURE_COOKIE=` HTTPS fallback, bounded `--password-stdin`, and NUL-byte password rejection |
| 2026-11-27 | `f1e48864d74ebeefea8640f61c03e897c50a6ea2` (`feat/phase-01-owner-authentication-reviewed`, PR #2) -> `776333f2320ca52c7d2f7255305fc100f818a9b3` (`main`) | GitHub Actions `ci.yml` (`46051330107` `pull_request`, `46051323625` `push`, `46053500009` `main` push) | PASS (all 9 jobs across 3 runs; 65 passed, 592 assertions per job) | Both PR #2 CI runs (`46051330107`, `46051323625` — all 6 jobs) and post-merge `main` CI run (`46053500009` on `776333f`) passed across `PHP 8.3 / SQLite`, `PHP 8.4 / SQLite`, and `PHP 8.3 / MySQL 8.0` (`composer audit` clean, Pint `38 files`, SQLite `journal=wal, busy_timeout=5000, seeded_users=0`, masked MySQL credentials); PR #2 (`https://github.com/ayjed/SitePulse/pull/2`) merged at `776333f2320ca52c7d2f7255305fc100f818a9b3` |
| 2026-11-27 | `audit/phase-01-final-acceptance` (branched from `776333f2320ca52c7d2f7255305fc100f818a9b3`, local Windows PHP 8.4.28 host) | `composer validate --strict`, `composer audit --locked`, `composer check-platform-reqs --lock`, `php vendor/bin/pint --test`, `php artisan test`, `npm ci && npm run build`, SQLite `PRAGMA` + tracked-file credential audit | PASS (65 passed, 586 assertions; Pint `38 files`; 0 advisories; 0 npm vulnerabilities) | Final Phase 01 acceptance verification: verified PHP 8.3+ lock compatibility (`0` excluded packages), `driver=sqlite, journal=wal, busy_timeout=5000, synchronous=1, users=0`, `git ls-files` zero tracked secrets/credentials, and GitHub Ruleset `#28256290` active on `main`; merged via PR #3 at `12dbd17a949cd0764ab64cae335fcb9511f70ed1` and Phase 01 approved by `@ayjed` |
| 2026-11-27 | `9d0a38291f12bc010548b8c8d7b7027af1fa9cc1` (`feat/phase-02-safe-http-client`, PR #4 initial run) | `php vendor/bin/pest --testsuite=Security`, `php artisan test`, GitHub Actions `ci.yml` (`46058197673` `pull_request`, `46058189589` `push`) | CI Jobs PASS (`207 passed, 887 assertions` per job); NO-GO in review | Initial `SEC-01`–`SEC-16` baseline passed all 6 jobs across `PHP 8.3`, `PHP 8.4`, and `MySQL 8.0`, but independent review flagged Finding 1 (caller-supplied custom header forwarding & missing header validation) |
| 2026-11-27 | `feat/phase-02-safe-http-client` (local Windows PHP 8.4.28 host, Task 12 remediation) | `php vendor/bin/pest --testsuite=Security`, `php artisan test`, `php vendor/bin/pint --test`, `composer validate --strict`, `composer audit --locked`, `npm run build` | PASS (`Security`: 159 passed, 373 assertions; Full suite: 224 passed, 959 assertions; Pint `56 files`; 0 advisories) | Covers `SEC-01`–`SEC-16` plus custom header prohibition, cross-origin cookie/auth isolation, User-Agent CR/LF injection prevention, NAT64/SIIT/Teredo/6to4/site-local IPv6 blocks, millisecond redirect deadlines, header-flood classification, and error credential redaction |
| 2026-11-27 | `c7a94d512c316ea2a58a03da4f134ef888ce6acc` (`feat/phase-02-safe-http-client`, PR #4) -> `d1d85b8ceae988c36013f3220657a9ed873f3987` (`main`) | GitHub Actions `ci.yml` (`46068385086` `pull_request`, `46068377174` `push`) | PASS (6/6 jobs passed; 224 passed, 965 assertions per job) | Both PR #4 CI runs passed across `PHP 8.3 / SQLite`, `PHP 8.4 / SQLite`, and `PHP 8.3 / MySQL 8.0` (Pint `56 files`, `composer audit` clean); PR #4 merged into `main` at `d1d85b8ceae988c36013f3220657a9ed873f3987` |
| 2026-11-27 | `feat/phase-02-monitor-crud` (PR #5) -> `0f29c215573a64786c64208cad2e64b2210e68fd` (`main`) | `MonitorCrudTest`, `Security` suite, full Pest suite, Pint, Composer checks, `npm ci && npm run build` | MERGED (PR #5 into `main` at `0f29c215`) | Verified `monitors` schema, single-owner CRUD/pause/resume authorization, `SafeHttpClient::validateUrl()` rejections, and SQLite/MySQL portability |
| 2026-11-27 | `56a8c9ef04697e952c3969d045efa98db8b2313c` (`feat/phase-02-scheduled-engine`, Draft PR #6 initial) | `ScheduledMonitoringEngineTest`, `SafeHttpCurlIntegrationTest`, `MonitorCrudTest`, `Security` suite, full `php artisan test`, `pint --test`, `composer validate/audit/check-platform-reqs`, `npm ci && npm run build` + GitHub Actions `46080662541` & `46080657822` | PASS (`259 passed, 1551 assertions` across `PHP 8.3`, `PHP 8.4`, `MySQL 8.0`) | Initial Draft PR #6 passed CI across all 6 jobs; independent review flagged whole-run deadline budget, synchronous DNS timeout controls, and same-second stale revision protection |
| 2026-11-28 | `57ed871e06408b6faf748cd86e2a142f821bf099` (`main`, PR #6 Task 14 merge) | GitHub Actions `ci.yml` (`PHP 8.3`, `PHP 8.4`, `MySQL 8.0`) | MERGED (PR #6 into `main` at `57ed871e`) | Verified whole-run deadlines, `NativeDnsResolver` deadline checks, persistent `monitors.revision` compare-and-swap races, and `SITEPULSE_SCHEDULED_CHECKS_ENABLED=false` opt-in scheduler gating |
| 2026-11-28 | `87be52c3f0018498a280868e8aeb9c1c33960f94` (`feat/phase-02-incidents-retention`, PR [#7](https://github.com/ayjed/SitePulse/pull/7)) -> `053ca85dd061e7caa0acea8a79d363c8eb36ddcf` (`main`) | `IncidentLifecycleAndAlertsTest`, `NotificationDispatchConcurrencyTest`, `HistoryPruningTest`, `ScheduledMonitoringEngineTest`, `MonitorCrudTest`, `Security` suite, full `php artisan test`, `pint --test`, `composer validate/audit/check-platform-reqs`, `npm ci && npm run build` + GitHub Actions CI (`46133968179`, `46133964903`, `46134436723`) | PASS & MERGED (`main` at `053ca85d`; `283 passed, 1898 assertions`) | Covers `STATE-01`–`STATE-05`, fenced `claim_token` + `claim_version` stale-worker protection, final-attempt stale reconciliation, HTTP-runner/SMTP decoupling (`sitepulse:dispatch-notifications`), bounded `--limit`/`--deadline`, independent opt-ins (`SITEPULSE_ALERTS_ENABLED=false`, `SITEPULSE_SCHEDULED_NOTIFICATIONS_ENABLED=false`, `SITEPULSE_PRUNE_CHECKS_ENABLED=false`), `config:cache`, portable constraints, TLS cycle, and chunked `sitepulse:prune-checks` retention across `PHP 8.3 / SQLite`, `PHP 8.4 / SQLite`, and `PHP 8.3 / MySQL 8.0` |
| 2026-11-28 | `audit/phase-02-final-acceptance` (PR [#8](https://github.com/ayjed/SitePulse/pull/8) -> `91562c61241cd2cf49ac919489db42cb68ac83b1`, PHP 8.4.28 / Windows) | Full verification checklist + isolated Phase 02 loopback/SQLite WAL benchmarks | PASS (`283 passed, 1898 assertions`; Pint `105 files`; `0` advisories; `0` npm vulns; `68.92 MiB` @ 432K rows variance noted -> accepted exception) | Verified all PRs #4–#7 merged cleanly, `Security` suite (`159 passed, 373 assertions`), 50-monitor peak CLI memory (`40 MB` @ concurrency 5, `42 MB` @ 10), batch DB `2.08x` speedup (`67.67 ms` vs `140.61 ms`), `14,400`-row prune (`1.12s`), `25`-alert dispatch (`130.96 ms`), and `68.92 MiB` 30d 1-min SQLite footprint exceeding the `<= 50 MB` target (post-merge `main` CI run `46136782144` PASS); documented in `docs/audits/PHASE_02_FINAL_ACCEPTANCE.md` |
| 2026-11-28 | `docs/phase-02-approval` (from `91562c61`, PHP 8.4.28 / Windows) | Docs-only Phase 02 closeout & full verification checklist | PASS (`283 passed, 1898 assertions`; Pint `105 files`; `0` advisories; `0` npm vulns; Vite `61 modules` built) | Recorded `@ayjed` Phase 02 formal approval (`2026-11-28`) and accepted `68.92 MiB` SQLite 1-minute 30-day storage exception while keeping `SITEPULSE_HISTORY_RETENTION_DAYS=30` unchanged and Phase 03 `NOT STARTED` |
| 2026-11-28 | `89a57ed077dda402f309bea88e768a775593cb53` (`codex/phase-05-deployment-rehearsal`, Windows host + GitHub Actions `ubuntu-latest`) | `Deployment Rehearsal` (`46177849505`) + local Windows check probe | PASS on Linux CI staging; Windows local SQLite BLOCKED by Smart App Control | Windows host blocked unsigned `php_pdo_sqlite.dll` (`CodeIntegrity 3033/3077/3118`; `MonitorCrudTest` `exit=2`). Maintainer-authorized `SitePulse CI Staging — GitHub Actions Ubuntu / PHP 8.4 / SQLite` (`nginx+php-cgi` HTTPS, `--no-dev`, `VACUUM INTO` restore, stale cache recovery, loopback SMTP TLS, overlap/prune, same-version redeploy) and `MySQL 8.0.46` dump/restore both passed (`46177849505`); PR #21 (`a1bffde6`, `CI` `46178226368` 4/4, `Deployment Rehearsal` `46178220115` 2/2) squash-merged at `7240503498e56790ebcad63c565fba953f5f0d73`; documented in [P05-02 audit](audits/P05_02_DEPLOYMENT_REHEARSAL.md) |
| 2026-11-28 | `docs/phase-05-open-source-readiness` (PR [#22](https://github.com/ayjed/SitePulse/pull/22)) -> `7f9a5a9ee350016bc4c707b266a8edd2f15d668b` (`main`) | Stage L doc, Markdown link, YAML/template, Composer strict & license inventory + `CI` (`46180158219`) | PASS & MERGED (PR #22, 4/4 CI PASS) | Verified `git diff --check`, Markdown links/anchors, YAML syntax, `composer validate --strict`, `composer audit --locked`, locked dependency licenses (`127` PHP + `169` npm entries), `pint --test` (`121 files`), and PR #22 squash-merge at `7f9a5a9ee350016bc4c707b266a8edd2f15d668b`; documented in [P05-03 audit](audits/P05_03_OPEN_SOURCE_READINESS.md) |
| 2026-11-28 | `docs/phase-05-product-presentation` (from `7f9a5a9e`, Windows host + GitHub Actions `ubuntu-latest`) | Chromium screenshot capture (`46183162635`), Markdown/image/YAML verification, Composer strict/audit, Pint, Vite build | PASS locally for doc/build/lint checks; SQLite PHP & Playwright deferred to PR CI | Captured and inspected 5 synthetic PNGs on Ubuntu CI (`46183162635`), verified GitHub PVR (`enabled: true`), verified `@ayjed` Sponsors (`hasSponsorsListing: true`, HTTP `200`), updated authorized repository description & 15 topics, prepared [P05-05 accessibility plan](audits/P05_05_ACCESSIBILITY_PLAN.md), and validated Markdown/images/YAML/Composer/Pint/Vite; documented in [P05-04 audit](audits/P05_04_PRODUCT_PRESENTATION.md) |

> **Rule:** Never mark a test passed without having executed the command and verified the output.

P03-05 local Windows verification passed 337 PHP tests with 2,360 assertions, 17 Chromium tests (49 axe scans) and 3 targeted Firefox tests. The [acceptance audit](audits/PHASE_03_FINAL_ACCEPTANCE.md#6-verification) records the exact commands and historical versus current evidence.
