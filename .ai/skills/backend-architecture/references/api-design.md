# HTTP API design basics (depth)

Contents: [Resource naming](#resource-naming) · [Methods](#methods) · [Status codes](#status-codes) ·
[Error format](#error-format) · [Pagination, filtering, sorting](#pagination-filtering-sorting) ·
[Data conventions](#data-conventions) · [Versioning](#versioning-and-compatibility) ·
[Long-running operations](#long-running-operations) · [Security checklist](#security-checklist-for-endpoints)

Applies to JSON APIs and to the HTTP endpoints behind server-driven SPAs (e.g. Inertia).
Server-driven page apps follow the same naming and status rules, but answer form
submissions with redirects instead of JSON bodies. The stack's API skill turns these rules into
code (Laravel: `laravel-api` for route files, versioning, resources, the error shape, and tests).

## Resource naming

| Rule | Good | Bad |
|---|---|---|
| Plural nouns for collections | `/orders`, `/orders/{order}` | `/getOrders`, `/order/list` |
| Nest only for true ownership, max 2 levels | `/orders/{order}/items` | `/users/{u}/orders/{o}/items/{i}/notes` |
| kebab-case paths, consistent case in JSON fields | `/payment-methods` | `/paymentMethods`, mixed `snake`/`camel` keys |
| Non-CRUD business verbs as sub-resources or explicit action routes | `POST /orders/{order}/cancellation` | `POST /cancelOrder?id=5` |
| Name every route (stable identifier for links, redirects, typed client generation) | `orders.store` | unnamed routes |
| Never put secrets or personal data in URLs or query strings | body or headers | `?token=…&email=…` |

## Methods

| Method | Meaning | Safe | Idempotent |
|---|---|---|---|
| GET | read | yes | yes |
| POST | create / run a business operation | no | no (add an idempotency key when it matters) |
| PUT | replace a resource fully | no | yes |
| PATCH | partial update | no | not by default |
| DELETE | remove (or soft-delete) | no | yes |

GET never changes state (crawlers, prefetchers, and link previews call it).

## Status codes

| Code | When |
|---|---|
| 200 OK | read, update with body |
| 201 Created | resource created; include `Location` and the resource |
| 202 Accepted | long-running work queued; return a status resource URL |
| 204 No Content | success without body (delete) |
| 303 See Other | after a successful form POST/PUT/PATCH/DELETE in page apps (post/redirect/get) |
| 400 Bad Request | malformed syntax (unparseable JSON) |
| 401 Unauthorized | not authenticated |
| 403 Forbidden | authenticated but not allowed |
| 404 Not Found | missing, or hidden from this user (prefer 404 over 403 to avoid leaking existence) |
| 409 Conflict | state conflict (already cancelled, version mismatch, a retry while the first request with that idempotency key is still processing). Same key with a different payload: 422 |
| 422 Unprocessable Content | validation or business-rule failure on well-formed input |
| 429 Too Many Requests | rate limited; send `Retry-After` |
| 5xx | server faults only; never for client mistakes |

## Error format

- One format for every error. Prefer **RFC 9457 Problem Details** (`type`, `title`,
  `status`, `detail`, `instance`, plus extension members) for public APIs; keep the
  framework's standard validation shape (`message` + `errors: {field: [msg]}`) for 422s if
  the frontend already consumes it. Do not mix ad-hoc shapes.
- Include a stable machine code for business errors (`"code": "order_not_cancellable"`)
  so clients branch on codes, not on translated messages.
- Messages are user-safe and translatable; no stack traces, SQL, or internal IDs.
- Correlate: return a request ID header and log it with the error.

## Pagination, filtering, sorting

- Every list endpoint paginates. Users need page numbers or a total: offset pagination over an
  index, with a maximum `per_page`. Feeds, deep lists, infinite scroll: cursor pagination.
  Page sizes and thresholds are owned by [performance-ux](../../performance-ux/references/forms-and-lists.md).
- Sort is deterministic: requested order + unique tie-breaker (`created_at DESC, id DESC`).
- Response includes data plus navigation (`next`/`prev` cursor or links, and totals only
  when cheap; counting large tables is expensive).
- Filtering via explicit, allow-listed query params (`?status=paid&from=2026-01-01`);
  sorting via allow-listed fields (`?sort=-created_at`). Never pass raw column names
  through to the query.

## Data conventions

- Timestamps: ISO 8601 in UTC (`2026-11-08T10:00:00Z`); the client localizes.
- Money: integer minor units + ISO 4217 currency (`{"amount": 1250, "currency": "LYD"}`); the
  exponent per currency and other money rules are in [financial-integrity](../../secure-coding/references/financial-integrity.md).
- IDs: opaque strings in public APIs; use non-sequential IDs (ULID/UUID) where
  enumeration would leak volume or enable scraping.
- Booleans are booleans, enums are documented string values, absent ≠ null when it matters.
- Output only allow-listed fields through a resource/transformer; never serialize a whole
  model (leaks hidden columns, causes N+1).

## Versioning and compatibility

- Internal endpoints consumed only by the app's own frontend (e.g. Inertia pages) ship
  together with it: no versioning, but regenerate typed clients on every change.
- Public/mobile/third-party APIs are versioned from day one (`/api/v1`).
- Within a version, only additive changes: new optional fields, new endpoints, new enum
  values that clients are told to tolerate. Removing/renaming fields, changing types or
  meaning, or tightening validation requires a new version and a deprecation period
  (announce, `Deprecation`/`Sunset` headers, then remove).

## Long-running operations

Return `202 Accepted` with a status resource (`/exports/{export}`) that reports
`pending → processing → done/failed` and a result link. Notify via polling or push.
Never hold an HTTP request open for minutes.

## Security checklist for endpoints

- [ ] Authenticated unless intentionally public; authorization per object (no IDOR/BOLA).
- [ ] Mass assignment guarded: only validated, allow-listed fields reach the model.
- [ ] Rate limits on login, OTP, password reset, search, exports, and other expensive calls.
- [ ] Request and upload limits; CSRF on cookie-authenticated writes.
- [ ] Sensitive responses not cached by shared caches (`Cache-Control: private, no-store`).
