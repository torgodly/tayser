# Security testing

Contents: [Minimum per endpoint](#minimum-per-endpoint) · [Recipes](#recipes) ·
[CI gates](#ci-gates) · [Final review](#final-review) · [Checklist](#checklist)

Test design, layers, and the general endpoint matrix live in
[testing-strategy's what-to-test reference](../../testing-strategy/references/what-to-test.md).
Framework test helpers and ready snippets are in the packs' `references/stack-*.md` files
next to this one. This file adds the security-specific cases and recipes. Security tests
are **negative tests**: they prove that something does *not* happen.

## Minimum per endpoint

| Case | Expected |
|---|---|
| Guest | Redirect to sign-in (pages) or 401 (API) |
| One refused role | 403 (full role × ability matrix lives in policy tests) |
| Another user's or tenant's record | 404, and the record is unchanged |
| Unexpected protected fields in the payload (`role`, `balance`, `tenant_id`, `status`) | Ignored; values unchanged |
| Response or page props | Exact allow-listed keys; no hidden, secret, or other-user fields |
| Each abuse case in the threat model | The control's outcome (domain error, 409, 429, 404) and nothing persisted |

## Recipes

Pseudo-code; translate into the project's test framework.

**1. Route coverage (every route protected unless allow-listed).**
```text
public = {"home", "login", "password.request", "webhooks.provider", "up"}
for route in router.all():
    if route.name in public: continue
    assert route.middleware contains an auth or signature middleware, else fail with route.uri
```
New public routes then need an explicit, reviewable allow-list entry.

**2. Cross-tenant dataset.** Create two tenants with identical data. Act as tenant A against
every ID of tenant B for each endpoint (show, update, delete, export, download). Expect 404 and
no change.

**3. Mass assignment.** Submit a valid payload plus `role=admin`, `balance=999999`,
`tenant_id=<other>`, `is_verified=true`. Assert the response succeeds and those columns did not change.

**4. Idempotency replay.** Send the same money request twice with the same key: one record,
one ledger movement, the same response. Same key with a different amount → 422.

**5. Stale read (race without threads).** Load the account, then lower its balance through a
direct update (simulating a concurrent request), then run the debit with the stale object.
The action must re-read under a lock or use a conditional update, so the debit fails. This
catches "check in memory, then write" deterministically. Add a real parallel test (two
processes or connections) for the most critical paths if the stack makes it practical.

**6. Fail closed mid-operation.** Make the second step of a multi-step transfer throw (fake
the ledger writer or the provider client). Assert that no partial entries exist, balances are
unchanged, no side effect was dispatched, and the user sees a generic error.

**7. Webhook authenticity.** Missing signature, wrong signature, valid signature with a stale
timestamp, a replayed event ID, and a signed event whose amount differs from the order: each
is rejected or ignored, and nothing changes. A valid event processes once.

**8. Rate and velocity limits.** The N+1th login, OTP, or transfer attempt in the window → 429
or a domain error. The limit key includes the account and the IP where the rule says so.

**9. Injection on dynamic query parts.** Sort and filter parameters with `name; DROP`,
`created_at desc, (select…)`, unknown columns → validation error or the default order, never
a database error.

**10. Escaping.** Render every user-controlled text field with `<script>` and quote payloads
in HTML views and emails. Assert the escaped form is present and the raw payload is absent.

**11. Security headers.** One request to an HTML page asserts HSTS (in production config),
CSP with a nonce, `X-Content-Type-Options`, `Referrer-Policy`, `frame-ancestors`, and
`Cache-Control: no-store` on an authenticated page.

**12. Log redaction.** Trigger a validation failure and an exception on a request carrying a
password, OTP, and token. Assert the captured log and error-report payload contain none of them.

**13. Production config.** With the environment set to production: debug is off, dev-only
routes and tools are not registered, and an unknown `Host` header is rejected.

**14. Auth flows.** Wrong password vs unknown account give the same status and message;
lockout or throttling engages; the session ID changes after login; logout invalidates the
session server-side; a reset token works once and expires.

## CI gates

Cheap, automatic checks. If one is missing, mention it; an owner proposal installs checks.

| Gate | How | Fails on |
|---|---|---|
| Dependency advisories | The audit commands in [package-first](../../package-first/SKILL.md) | an unignored advisory |
| Dangerous primitives | Arch preset (e.g. Pest `arch()->preset()->security()`), lint `no-eval`, `react/no-danger` | any use without an approved escape hatch |
| Route coverage, headers, production config | Recipes 1, 11, 13 as tests | a gap |
| Secrets | Secret scanning (or gitleaks in CI) | a detected secret |

## Final review

Self-review the diff against the `secure-coding` checklist and the threat-model cases. For
Tier 2, a built-in `/security-review` (when available) is a useful extra pass; treat its
findings as leads. Report residual risks.

## Checklist

- [ ] Guest, refused role, other tenant (404), extra fields, and response shape tested per endpoint
- [ ] One negative test per threat-model case
- [ ] Money paths: idempotency replay, stale-read race, fail-closed rollback
- [ ] Webhooks: signature, timestamp, replay, amount mismatch
- [ ] Headers, log redaction, and production config tested once per app
