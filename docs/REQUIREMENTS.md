# Product Requirements Document

**Status:** APPROVED (Phase 00 requirements baseline; subsequent accepted decisions remain authoritative)
**Date:** 2026-11-23  
**Target Milestone:** v1.0.0 MVP  

---

## 1. Problem Statement
Small site owners, solo PHP developers, and boutique agencies need actionable uptime and latency monitoring for their sites and client portfolios. Existing solutions either require deploying complex, resource-heavy observability stacks (Prometheus, Grafana, Datadog) or incur high recurring SaaS fees with aggressive monitor limits.

SitePulse provides a self-hosted, lightweight, and trustworthy uptime monitor that installs on compatible PHP infrastructure (documented in [docs/HOSTING_REQUIREMENTS.md](HOSTING_REQUIREMENTS.md)), runs autonomously via cron, alerts only when genuine outages occur, and enforces strict security controls to prevent internal network abuse.

---

## 2. Target Personas & Use Cases

### Personas
1. **Solo PHP / Web Freelancer:** Maintains 5–25 client websites on VPS or modern shared hosting; needs reliable availability history and immediate outage alerts before clients notice.
2. **Small Agency Technical Lead:** Needs an internal dashboard to observe uptime and SSL certificate expiration across client production domains.
3. **Indie Developer / Maker:** Self-hosts personal side projects; wants zero-cost, low-maintenance monitoring with SQLite storage.

### Concrete Use Cases
- **Use Case 1 (Availability & Outage Alerting).** An e-commerce client site begins returning 500 errors. SitePulse confirms the outage on the second consecutive failure and records one outage notification event. Two consecutive successful checks confirm recovery, close the incident and record one recovery event with downtime duration. A separate dispatcher attempts email delivery to the current authorized owner.
- **Use Case 2 (TLS Certificate Expiration Warning):** A client's Let's Encrypt certificate fails to auto-renew due to an HTTP-01 challenge issue. SitePulse observes that the certificate expires in 14 days and notifies the administrator before browsers start displaying security warnings.
- **Use Case 3 (Maintenance & Pause):** A developer is deploying a major upgrade. They log into SitePulse, pause the monitor with a single click, perform the deployment, and resume monitoring when verification completes, preventing false incident logs.

---

## 3. Scope & Feature Specifications (v1 MVP)

### 3.1 Account & Access Control (FR-1)
- **Single-Tenant Admin Model:** Designed for a single authenticated site owner.
- **Secure Authentication:** Standard session-based login with strong password hashing (bcrypt/argon2id), CSRF protection, and rate-limited login attempts (max 5 attempts per minute).
- **Initial Setup:** Owner account provisioned via CLI artisan command (`php artisan sitepulse:create-owner`) or a first-run web installation screen.

### 3.2 Monitor Management (FR-2)
- **CRUD Operations:** Create, Read, Update, Delete monitors.
- **State Control:** Pause and resume active monitoring.
- **Configurable Attributes:**
  - Friendly display name (e.g., "Client Store Production").
  - Target URL (strictly canonical `http://` or `https://` without credentials).
  - Check interval: selectable options (1, 5, 10, 15, 30, 60 minutes).
  - Expected HTTP response status code range (default: `200–299`; customizable for intentional 301/401 checks).
  - Request timeout: configurable between 2 and 15 seconds (default: 10 seconds).
  - Active toggle (boolean).

### 3.3 HTTP Health Check Engine (FR-3)
- **Outbound Check Execution:** Executes periodically via cron governed by monotonic execution deadlines.
- **User-Agent:** Identifies explicitly as `SitePulse/1.0 (+https://github.com/.../sitepulse)`.
- **Metrics Collected:** HTTP status code, total response time (latency in milliseconds), timestamp, failure classification (`TIMEOUT`, `DNS_FAILURE`, `CONNECTION_REFUSED`, `HTTP_ERROR`, `SSRF_BLOCKED`, `TLS_ERROR`, `DEADLINE_EXCEEDED`), and sanitized error message.
- **Security & Network Guardrails:** Strictly routed through `SafeHttpClient` with canonical URL validation, rejection of ambiguous IP representations, DNS pre-validation, private IP blocking, socket IP pinning, connected peer verification, proxy isolation, and hop-by-hop redirect inspection (see `docs/SECURITY.md`).

### 3.4 Outage Detection & Incident State Machine (FR-4)
- **Flapping Prevention:** Outage confirmation requires **$N = 2$ consecutive failed checks**. Recovery confirmation requires **$M = 2$ consecutive successful checks**.
- **Incident Lifecycle:**
  - `OPERATIONAL`: All recent checks healthy.
  - `PENDING_DOWN`: 1 check failed; awaiting confirmation check.
  - `DOWN`: Confirmed outage. An active `Incident` and its eligible notification event are recorded together.
  - `PENDING_RECOVERY`: 1 successful check following an outage; awaiting confirmation.
- **Incident Duration:** Calculated precisely between first confirmed failure timestamp and recovery timestamp.

### 3.5 TLS Certificate Inspection (FR-5)
- **Certificate verification.** Validate peer trust and hostname on every HTTPS hop. Use the configured HTTPS origin's verified leaf for expiry and transient issuer data. Persist expiry data when a usable origin observation is available.
- **Warning threshold.** Queue a warning at or below the configurable default of 14 days, compared in UTC at stored-second precision. Missing metadata preserves the last verified observation. Verified renewal or URL reset updates warning identity.
- **Availability failure.** A TLS verification error is a normalized failed check and follows the existing FR-4 incident thresholds. A verified certificate nearing expiry can produce a warning independently of a later HTTP failure. [ADR-0006](decisions/ADR-0006-tls-origin-verification.md)

### 3.6 Notifications & Alerting (FR-6)
- **Delivery channel.** SMTP is the initial external transport. Log and array are development and testing transports. Direct Mailgun and Postmark APIs, Sendmail and failover remain outside the approved initial contract. See the [maintainer amendment to ADR-0004](decisions/ADR-0004-incident-state-and-alerts.md).
- **Authenticated TLS.** Alert dispatch requires verified implicit TLS or mandatory STARTTLS. Unsafe or conflicting resolved TLS settings are rejected before an event claim. The approved policy applies independently of the application environment or configured port.
- **Event triggers.** Record eligible outage and recovery transitions and verified TLS expiry warnings in the same transaction as monitor state. Revalidate queued TLS warnings against current monitor and recipient state before dispatch.
- **Deduplication.** Unique keys in `incident_notifications` govern durable events. Delivery attempts are bounded. A retry after an ambiguous SMTP response or missing application acknowledgement can result in duplicate provider acceptance.
- **Recipient and timeout.** The separate dispatcher uses the current eligible owner and resolves an SMTP socket inactivity timeout of 1–5 seconds. SMTP runs outside health checks and does not have a strict whole-message deadline.

### 3.7 Status Dashboard (FR-7)
- **Overview Screen:** Clean list of all monitors with current status badges (`Operational`, `Down`, `Degraded`, `Paused`).
- **Detail View:**
  - Calculated uptime percentage over 24 hours, 7 days, and 30 days.
  - Response time latency sparkline/graph for recent checks.
  - Incident history table (start time, resolution time, duration, failure cause).
- **Accessibility:** Full WCAG 2.1 AA compliance, keyboard navigation, clear text indicators alongside color status badges.

### 3.8 Storage & Data Pruning (FR-8)
- **Default Database:** SQLite with Write-Ahead Logging (WAL) enabled; MySQL 8.0+ supported.
- **Batch Persistence:** Check results are committed in batch transactions to reduce lock contention.
- **Automated Retention:** Daily scheduled command (`sitepulse:prune-checks`) purging raw check results older than 30 days. Historical `incidents` records are preserved permanently.

---

## 4. Measurable Non-Functional Targets

| Metric | Target | Verification Method |
|---|---|---|
| **Security (SSRF)** | 100% block rate for private/loopback/cloud metadata IPs and ambiguous formats | Negative security test suite (SEC-01 to SEC-16) with mock DNS/sockets |
| **Execution Memory** | Target $\le 45$ MB peak per cron execution | CLI memory profiling during check runs in CI |
| **Check Latency Budget** | Target 50 monitors checked in $\le 25$ seconds | Asynchronous connection pooling (concurrency 5–10) |
| **Accessibility** | WCAG 2.1 AA compliant | Axe core audit and keyboard navigation test |
| **Storage Growth** | Target $\le 50$ MB database size for 10 monitors over 30 days | Measured under SQLite WAL in Phase 02 |
| **Deterministic behavior** | 0 duplicate durable notification events during simulated flapping | Incident state machine and outbox tests |

---

## 5. Explicit Non-Goals for v1
- Multi-tenancy, team organizations, or public registration.
- Multi-region or distributed probing agents.
- Browser-based synthetic user journey automation (Puppeteer/Playwright).
- Public arbitrary URL proxying or public status pages (v1 dashboard is authenticated owner-only).
- SMS, Slack, Discord, Telegram, or Webhook notifications (deferred to v1.1).
- Sub-minute checking intervals (e.g., 10-second checks).
- Full application performance monitoring (APM) or database query tracing.
