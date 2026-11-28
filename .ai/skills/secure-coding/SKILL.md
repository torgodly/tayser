---
name: secure-coding
description: "Use when feature-workflow A1 rates a change Tier 2: sign-in, sessions, roles, tenant data, admin screens, money, personal data, uploads, exports, outbound URLs, webhooks, tokens, secrets, CORS/CSP. Tier 1 (endpoint, form, query, rendered content) walks only its Checklist. Gives the rules per risk, a short threat model for money, auth and personal data, and security tests. Not for package choice."
---

# Secure Coding

Apply the rules for the risks your change touches and prove each control with a negative test.
This skill owns the **money rules** ([references/financial-integrity.md](references/financial-integrity.md))
and **log hygiene** ([references/logging-and-alerting.md](references/logging-and-alerting.md)).
Packs add `references/stack-*.md` here with the framework APIs; read the ones present.

| Tier (feature-workflow A1) | Run |
|---|---|
| 0 | Nothing |
| 1 | The [Checklist](#checklist) only |
| 2 | The sections below that match the change, the Checklist, and a human-review flag in your report |

## Threat model (only for money, auth or personal data)

At most 5 lines in the plan: what is at stake, who could abuse it and how, and the control and
test for each case. Skip it for other Tier 2 changes. Example and abuse-case prompts:
[references/threat-model.md](references/threat-model.md).

## Authorization

- Deny by default. Every user-reachable action checks **this actor** on **this object** on the server.
- Load records through the actor's or tenant's scope; out-of-scope records answer 404.
- Never trust client-sent identity, role, tenant, owner ID, price, fee, or balance.
- Admin and staff surfaces: separate policies, MFA, every write audited.

Depth: [references/authorization.md](references/authorization.md).

## Untrusted input

| Input | Rule |
|---|---|
| Any field | Validate at the edge: type, format, length, range, enum. Reject; don't "fix" |
| Fields written to a record | Only validated, role-allowed fields; the mass-assignment guard stays on |
| Sort, filter, column names | Map from an allow-list |
| Shell, template, regex, XML, deserialization | Never from user strings |
| Files | Type by content, size cap, generated name, private storage |
| URLs the server fetches | Allow-listed hosts, `https`, private/metadata IPs blocked, no redirects |
| Redirect targets | Relative paths or allow-listed hosts |

Depth: [references/input-and-injection.md](references/input-and-injection.md).

## Output and the browser

- Encode for the output context; raw HTML only after a server-side sanitizer.
- Everything sent to the client is public to that user: send only allow-listed fields.
- Cookie-auth writes need CSRF; CORS lists exact origins, never `*` with credentials.
- Security headers and a nonce CSP on HTML responses; sensitive pages `no-store`.

Depth: [references/browser-security.md](references/browser-security.md).

## Authentication and sessions

- The framework's auth or a vetted package; no home-made hashing, tokens, or crypto.
- Passwords: ≥ 15 characters without MFA (≥ 8 with), accept ≥ 64, no composition rules,
  breached passwords blocked.
- MFA for staff, admin, and money movers; re-authenticate before payee, payout, email, phone, or MFA changes.
- Generic login and reset messages; throttle per account and IP; rotate the session ID on
  login; revoke sessions server-side on logout and password change.

Depth: [references/authentication-and-sessions.md](references/authentication-and-sessions.md).

## Sensitive data and secrets

- Collect only what the feature needs. Card numbers and CVV never reach your servers.
- Encrypt restricted fields at rest, mask them in the UI, keep them out of logs, URLs, and fixtures.
- Secrets per environment and rotatable; production runs with debug off.

Depth: [references/data-protection.md](references/data-protection.md),
[references/secrets-config-and-dependencies.md](references/secrets-config-and-dependencies.md).

## Money

- Integer minor units per currency exponent (LYD 3 decimals, JPY 0) or exact decimals; never floats.
- The server computes every price, fee, and total; amount > 0 and ≤ limit; currency matches.
- Idempotent and race-safe (key + lock or conditional update); the ledger is append-only.

Rules: [references/financial-integrity.md](references/financial-integrity.md).

## Fail closed

- An exception in an authorization, validation, signature, or payment path **denies**.
- A multi-step value transfer runs in one transaction and rolls back completely.
- Users see a generic message with a reference ID; details go to the logs.
- Everything has a limit: request and upload size, page size, timeout, retries, rate.

Security events and audit entries: [references/logging-and-alerting.md](references/logging-and-alerting.md).

## Prove it

Endpoint tests for guest, refused role, other tenant (404), and ignored extra fields, plus one
negative test per threat-model case. Recipes: [references/security-testing.md](references/security-testing.md).
OWASP mapping: [references/owasp-top-10-2025.md](references/owasp-top-10-2025.md).

## Checklist

Self-contained for Tier 1 (feature-workflow links to `#checklist`).

- [ ] Every action checks this actor on this object on the server; records load through the actor's or tenant's scope; out-of-scope answers 404
- [ ] Input validated at the edge; records built only from validated, allowed fields; no string-built SQL, shell, or HTML; sort and filter columns allow-listed
- [ ] Uploads, server-side URL fetches, and redirect targets follow their allow-lists
- [ ] The client receives only allow-listed fields; no secrets, tokens, or personal data in props, URLs, or logs; errors fail closed
- [ ] Negative tests pass: guest, refused role, other tenant → 404, extra fields ignored (Tier 2: each threat-model case too)
