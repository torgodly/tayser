# Error handling and configuration (depth)

## Error taxonomy

| Kind | Example | Who handles | Response (HTTP) | Report/log? |
|---|---|---|---|---|
| Validation | missing field, bad format | edge validator | 422 with field errors (page apps: redirect back with errors) | no |
| Authentication | no/expired session | framework middleware | 401 / redirect to login | no |
| Authorization | not allowed on this object | policy check | 403 (or 404 to hide existence) | no (audit if sensitive) |
| Not found | unknown ID | binding/lookup | 404 | no |
| Business rule | `OrderNotCancellable`, `InsufficientBalance` | domain error from the action | 422 or 409 with stable code | no (it's an expected outcome) |
| Conflict/concurrency | version mismatch, duplicate key | action / DB constraint | 409 | warn if frequent |
| Transient infrastructure | timeout, connection reset, 503 from provider | retry with backoff (idempotent ops only), then fail | 503 / job retry | yes, with context |
| Bug | null dereference, type error | central handler | 500 generic message | yes, alert |

## Rules

1. **Expected outcomes are not crashes.** Model them as named domain errors (exceptions or
   result types, per stack convention) carrying the data the client needs.
2. **Map centrally.** One place converts domain errors to transport responses (exception
   handler/renderer). Entry points do not try/catch domain errors one by one.
3. **Never swallow.** Catch only to (a) add context and rethrow, (b) translate to a domain
   error, or (c) apply a deliberate fallback that you log. Empty catch blocks are banned.
4. **Fail fast at boundaries.** Validate input at the edge, config at boot, and external
   responses at the infrastructure client (unexpected shape → typed error).
5. **External calls**: explicit timeout on every call, bounded retries with jitter for
   idempotent requests only, circuit-breaking/backoff for flapping providers.
6. **User-facing messages** are actionable and translatable ("This order has already
   shipped and can no longer be cancelled"), never internals.
7. **Log with context, not secrets**: what to log and what never to log is in
   [logging-and-alerting](../../secure-coding/references/logging-and-alerting.md).
8. **Background failures are visible**: failed jobs are recorded, alerting exists for
   repeated failures, and the job's failure hook cleans up or notifies.

## Domain error shape (pseudo-code)

```text
class OrderNotCancellable extends DomainError
    code   = "order_not_cancellable"      // stable, for clients and tests
    status = 409                           // mapping hint for the central handler
    constructor(Order order): message = translate("orders.not_cancellable", order.number)
```

Tests assert the error type/code, not the message text.

## Configuration

| Rule | Why |
|---|---|
| Read environment variables only in config files; application code reads the config layer | config caching works; one place to see every setting |
| Every config key has a safe default for local dev or fails fast when required in production | no silent misconfiguration |
| Feature toggles and tunables live in config or a feature-flag package, not hard-coded constants | change without code edits |
| Per-environment differences are config values, never `if (env == 'production')` branches in business code | identical code paths in every environment |
| Document every env var in the example env file with a comment | onboarding, AI navigation |

## Secrets

- Secrets (API keys, DB passwords, signing keys) live only in the environment or a secret
  manager; never in the repository, fixtures, logs, error messages, or frontend bundles.
- Only variables explicitly prefixed for the client (e.g. `VITE_`) reach the browser;
  treat every such value as public.
- Rotate on suspicion; prefer short-lived and scoped credentials.
- Enable secret scanning / push protection on the repository.

## Checklist

- [ ] Each expected failure is a named domain error, mapped to a response in one place.
- [ ] No empty catch, no catch-and-continue inside transactions.
- [ ] Every external call has a timeout; retries only for idempotent operations.
- [ ] Logs carry correlation and entity IDs, never secrets or personal data.
- [ ] Env vars are read only in config; new vars are documented in the example env file.
