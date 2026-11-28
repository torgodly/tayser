# OWASP Top 10:2025 → checks while coding

Contents: [At a glance](#at-a-glance) · [What changed](#what-changed-from-2021) ·
[A01–A10](#a01a10-checks) · [API Security Top 10 crosswalk](#api-security-top-10-2023-crosswalk)

Use this list as a coding checklist, not as an audit report. Each category lists the checks
an agent performs while writing the code, and how they are proven or enforced.

## At a glance

| ID | Risk | Check while coding | Skill step |
|---|---|---|---|
| A01 | Broken Access Control (incl. SSRF) | Actor × object check, scoped queries, URL-fetch allow-list | 2, 3 |
| A02 | Security Misconfiguration | Debug off, headers/CSP, exact CORS, dev tools absent | 4, 6 |
| A03 | Software Supply Chain Failures | `package-first` vetting, lockfile, audit in CI | 6 |
| A04 | Cryptographic Failures | TLS, vetted algorithms, field encryption, no custom crypto | 5, 6 |
| A05 | Injection (incl. XSS) | Bindings, allow-listed identifiers, context encoding | 3, 4 |
| A06 | Insecure Design | Threat model, limits, business-flow abuse controls | 1, 7 |
| A07 | Authentication Failures | NIST passwords, MFA, throttling, session rotation | 5 |
| A08 | Software or Data Integrity Failures | Signed webhooks, safe deserialization, append-only ledger | 3, 7 |
| A09 | Security Logging & Alerting Failures | Security events logged, redacted, alerted | 9 |
| A10 | Mishandling of Exceptional Conditions | Fail closed, roll back, no leaky errors | 8 |

## What changed from 2021

- **New:** A03 Software Supply Chain Failures (expands 2021's "Vulnerable and Outdated
  Components" to dependencies, build systems, and distribution); A10 Mishandling of
  Exceptional Conditions (error handling, logic errors, failing open).
- **Merged:** SSRF is now part of A01 Broken Access Control.
- **Renamed:** A07 Authentication Failures; A09 Security Logging & *Alerting* Failures.
- **Moved:** Security Misconfiguration rose to #2; Injection fell to #5; Insecure Design to #6.

## A01–A10 checks

### A01 Broken Access Control (incl. SSRF)
- Every action authorizes actor × object on the server; default deny.
- Lookups go through the actor's or tenant's scope; another tenant's record answers 404.
- Field-level: role decides which attributes can be read or written.
- Admin functions sit behind their own policies, not just hidden links.
- Server-side fetches of user-supplied URLs follow the SSRF rules (`input-and-injection.md`).
- No CORS wildcard with credentials. Directory listing off; files served through authorized routes.
- **Proven by:** endpoint tests (guest, refused role, other tenant), route-coverage test.

### A02 Security Misconfiguration
- Debug mode and verbose errors off in production; stack traces never reach users.
- Dev-only routes and tools (debug bars, devtools, log viewers) registered only locally.
- Security headers + CSP on every HTML response; cookies `Secure`, `HttpOnly`, `SameSite`.
- Trusted hosts and trusted proxies configured explicitly.
- Default credentials, sample apps, and unused features removed.
- **Proven by:** header test, "dev routes absent in production" test, config review at deploy.

### A03 Software Supply Chain Failures
- New dependencies only via `package-first` (verify the package exists and is legitimate;
  agents hallucinate names).
- Lockfiles committed; CI installs from them (`composer install`, `npm ci`).
- Audit in CI; install scripts disabled where the ecosystem allows (`ignore-scripts=true`).
- Third-party scripts in pages need owner approval, a CSP entry, and Subresource Integrity.
- CI actions pinned to commit SHAs; CI tokens least-privilege.
- **Proven by:** `composer audit` / `npm audit` before adding or upgrading packages ([package-first](../../package-first/SKILL.md)).

### A04 Cryptographic Failures
- TLS for every connection, including internal services, database, and mail.
- Passwords: Argon2id or bcrypt through the framework. Never MD5/SHA-1/plain SHA-256 for passwords.
- Tokens from a CSPRNG, ≥ 128 bits; compare secrets in constant time.
- Restricted fields encrypted at rest with keys from a secret store; rotation planned.
- No home-made crypto, no ECB, no static IVs, no hard-coded keys.
- **Proven by:** arch preset bans weak functions; review of every new crypto call.

### A05 Injection (incl. XSS)
- Parameterized queries; identifiers (columns, sort directions) from allow-lists.
- No shell with string input; argument arrays only, or no shell at all.
- Templates never built from user input (server-side template injection).
- Output encoded for its context; raw HTML only after an allow-list sanitizer.
- Header and log injection: strip CR/LF from values placed in headers or log lines.
- **Proven by:** injection tests on dynamic query parts, escaping tests on rendered fields.

### A06 Insecure Design
- Money, auth, and personal-data features get a short threat model ([threat-model.md](threat-model.md)).
- Business limits exist: per-transaction caps, velocity limits, quotas, pagination limits.
- Sensitive business flows have anti-automation (rate limits, step-up auth, cooldowns).
- Separation of duties for high-risk staff actions (maker-checker).
- **Proven by:** one negative test per abuse case.

### A07 Authentication Failures
- NIST SP 800-63B-4 password rules, breached-password check, MFA for staff and money movers.
- Generic errors, throttling per account and IP, no account enumeration.
- Session ID rotated on login and privilege change; server-side logout.
- Reset and OTP tokens are single-use, short-lived, and stored hashed.
- **Proven by:** auth flow tests (lockout, throttling, enumeration-safe responses).

### A08 Software or Data Integrity Failures
- Webhooks and callbacks verified by signature and timestamp before any processing.
- Never deserialize untrusted data into objects (PHP `unserialize`, Java/.NET native, YAML tags).
- Ledger and audit records are append-only; corrections are new records.
- Client-side state (hidden fields, signed cookies, JWT claims) is never trusted without verification.
- Build and deploy artefacts come from CI, not from a developer laptop.
- **Proven by:** webhook signature tests, arch preset banning `unserialize`.

### A09 Security Logging & Alerting Failures
- Log authentication/authorization failures, sensitive validation failures, high-risk actions.
- Logs carry when, where, who, what, result, and a correlation ID; no secrets or personal data.
- Alerts exist for spikes (failed logins, 403s, webhook signature failures, payment errors).
- **Proven by:** tests that a high-risk action writes an audit entry (`logging-and-alerting.md`).

### A10 Mishandling of Exceptional Conditions
- Fail closed: exceptions in auth, validation, signature, or payment paths deny.
- Multi-step operations are atomic; roll back everything on failure, never resume mid-way.
- One central exception handler; users get generic messages with a reference ID.
- Resources released in `finally`; every input and operation has a limit.
- Repeated errors from one source are throttled or blocked (probing).
- **Proven by:** tests that force a failure mid-operation and assert nothing persisted.

## API Security Top 10 (2023) crosswalk

For JSON and mobile APIs, also check these API-specific risks:

| API risk | Covered by |
|---|---|
| API1 Broken Object Level Authorization | A01 object checks (`authorization.md`) |
| API2 Broken Authentication | A07 (`authentication-and-sessions.md`) |
| API3 Broken Object Property Level Authorization | Field allow-lists in and out (`authorization.md`) |
| API4 Unrestricted Resource Consumption | Limits in A06/A10; pagination caps; upload caps |
| API5 Broken Function Level Authorization | Admin policies (`authorization.md`) |
| API6 Unrestricted Access to Sensitive Business Flows | Velocity limits (`financial-integrity.md`) |
| API7 Server Side Request Forgery | `input-and-injection.md` SSRF |
| API8 Security Misconfiguration | A02 |
| API9 Improper Inventory Management | Route list in living docs; retire old versions |
| API10 Unsafe Consumption of APIs | Validate third-party responses; timeouts; TLS (`backend-architecture`) |
