# Security logging and alerting

Contents: [Three kinds of records](#three-kinds-of-records) · [What to log](#what-to-log) ·
[Fields](#fields-on-every-security-event) · [Never log](#never-log) · [Alerting](#alerting) ·
[Checklist](#checklist)

**Canonical owner of log hygiene** (what to log, what never to log, redaction, alerting).
Other skills keep one line and link here. Error-handling mechanics (central handler, error
taxonomy) live in [backend-architecture's errors reference](../../backend-architecture/references/errors-and-configuration.md).

## Three kinds of records

| Record | Purpose | Store | Retention |
|---|---|---|---|
| Application log | Debugging and operations | Log pipeline / APM | Short (e.g. 14–30 days) |
| Security event log | Detecting attacks (failed logins, 403s, signature failures) | Same pipeline, tagged `security`, alertable | Medium (e.g. 90 days–1 year) |
| Audit trail | Proving who did what to money, data, and permissions | Database table or write-once store, append-only | Regulatory period |

Do not use the application log as the audit trail: it is lossy, mutable, and rotated.

## What to log

Use stable event names (OWASP Logging Vocabulary style) so alerts can match on them.

| Event | Example name | Record |
|---|---|---|
| Login success / failure, lockout | `authn_login_success`, `authn_login_fail`, `authn_login_lock` | Security log |
| MFA enrolled, removed, failed; step-up failed | `authn_mfa_*` | Security log + notify user |
| Password reset requested / completed; password changed | `authn_password_*` | Security log + notify user |
| Session or token created, revoked, reused refresh token | `session_*`, `authn_token_reuse` | Security log |
| Authorization failure (403, scoped 404 on a guessed ID) | `authz_fail` | Security log |
| Validation failure on sensitive endpoints (money, auth, admin) | `input_validation_fail` | Security log (counts, not values) |
| Webhook signature or timestamp failure | `webhook_signature_fail` | Security log |
| Rate limit or velocity limit hit | `limit_exceeded` | Security log |
| Money movement, refund, payout, manual adjustment | `transfer_created`, … | Audit trail |
| Role/permission change, user created/disabled, impersonation start/end | `privilege_*`, `user_*`, `impersonation_*` | Audit trail |
| Sensitive read: full PII reveal, export, KYC document view | `data_reveal`, `data_export` | Audit trail |
| Config or limit change by staff | `config_change` | Audit trail |

## Fields on every security event

- **When:** UTC timestamp (event time and log time if they differ).
- **Where:** app/service name, environment, route or job name, correlation/request ID.
- **Who:** actor ID (internal ID, not email), role, tenant ID, impersonator ID, source IP,
  user agent or device ID.
- **What:** event name, target type and ID, severity, a short safe description.
- **Result:** success / failure and the reason code.

Use structured logs (JSON key-value), not interpolated strings. Strip CR/LF and control
characters from any user-supplied value that is logged (log injection).

## Never log

Passwords (even wrong ones), OTPs, PINs, recovery codes, session IDs, access and refresh
tokens, API keys, `Authorization` and `Cookie` headers, encryption keys, connection strings,
full card numbers, CVV, bank account numbers, national IDs, KYC data, full request or
response bodies of sensitive endpoints, and personal data beyond the internal user ID.

- Configure redaction in the logger **and** in every error tracker or APM (request bodies,
  headers, query strings, breadcrumbs). E.g. mark sensitive parameters so they never appear
  in stack traces (PHP `#[\SensitiveParameter]`).
- Never log whole records, request payloads, or `toArray()` dumps.
- Tests can assert redaction: trigger an error with a password field and assert that the
  captured log does not contain it.

## Alerting

Logging without alerting fails A09. Start with these alerts, and tune the thresholds to traffic:

| Signal | Example threshold | Likely attack |
|---|---|---|
| Failed logins per account or per IP | > 10 in 5 min | Brute force, credential stuffing |
| `authz_fail` per actor | > 20 in 5 min | IDOR probing |
| Webhook signature failures | any burst | Forged callbacks |
| OTP sends per number or overall | sudden spike | SMS pumping, enumeration |
| Money movement anomalies | velocity rule hits, reconciliation mismatch | Fraud, double spend bug |
| Privilege changes or impersonation outside business hours | any | Insider or compromised staff |
| 5xx rate or repeated identical exceptions | spike | Probing, A10 failure |

- Alerts go to a channel someone watches, with a runbook link.
- Protect logs: restricted access, no deletion by the app's runtime credentials, and time in
  sync (NTP) so events correlate.
- Summarize floods: above a rate, record counts per window instead of every line, so
  attackers cannot flood the log to hide or to exhaust storage.

## Checklist

- [ ] Auth, authz, signature, limit, and sensitive validation failures emit named security events
- [ ] Money movement, privilege changes, sensitive reads, and staff config changes write audit entries
- [ ] Events carry when/where/who/what/result + correlation ID as structured fields
- [ ] No secrets, tokens, or personal data in logs, traces, or error trackers; redaction tested
- [ ] Alerts configured for brute force, probing, signature failures, OTP spikes, money anomalies
