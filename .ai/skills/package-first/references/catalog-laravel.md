# Vetted catalog: Laravel / PHP

Contents: Legend · 1 Built in: do not add · 2 Catalog by concern (auth · data · money ·
files · search · communication · ops · dev) · 3 Overlaps resolved · 4 Rejected

Pre-vetted for Laravel 13 + PHP 8.4: propose a pick by name with one line of why once its
"Needed when…" trigger holds. No registry checks. **Baseline** = a
[baseline-laravel.md](../../feature-workflow/references/setup-laravel.md) item (proposed by
an owner proposal). **Early** = usually needed in the first features. *When needed* = only on the
trigger. **Decision** = shapes the architecture: an ADR. `dev` = install with `--dev`. The last
column: ✅ supports Laravel 13 and PHP 8.4; ⚠️ see Notes.

## 1. Built in (framework or kit standard): do NOT add a package

| Need | Use | Don't add |
| --- | --- | --- |
| Business operations | `lorisleiva/laravel-actions` (kit standard) | service or command-bus packages |
| Typed routes in TS | `laravel/wayfinder` (starter-kit standard) | `tightenco/ziggy` |
| Live form validation | Only if the project's ADR chose Precognition. Then **all** form submissions go through a thin controller + Form Request that calls `Action::run()`. Precognition fails on action routes. Never mix the two styles | client-side copies of server rules |
| Simple search | `whereLike()` (database-agnostic, case-insensitive by default); `whereFullText()` + full-text index (MySQL, MariaDB, PostgreSQL); then Scout's `database` driver (first-party, no search server) | a search engine before measuring |
| Passkeys, 2FA, reset, verification | `laravel/fortify` (first-party; passkeys documented for 13.x) | `spatie/laravel-passkeys`, raw `pragmarx/google2fa` |
| API layer | Form Requests (`#[FailOnUnknownFields]`), API Resources (`JsonResource`; `JsonApiResource` only when an ADR makes the version JSON:API), `#[Authorize]`, `throttleApi()`, Sanctum abilities; idempotency keys = the `laravel-api` template middleware | transformer packages (`spatie/laravel-fractal`), third-party JSON:API serializers, idempotency packages |
| Semantic / vector search | `whereVectorSimilarTo`, `vector` column, `AsVector` cast (needs `laravel/ai`) | pgvector wrapper packages |
| Outbound HTTP | `Http` client (retry, pool, fake) | Guzzle wrappers (Saloon only for SDK-sized integrations, §2) |
| UUID / ULID keys, enums, column encryption | `HasUuids` / `HasUlids`; PHP enums + casts + `Rule::enum`; `encrypted` casts | UUID, enum or encryption packages |
| One-off slug; number / currency display | `Str::slug()`; `Number::format()`, `Number::currency()` (intl) | sluggable for one string; formatting libs (math → `brick/money`) |
| Rate limiting, CSRF + origin check | `RateLimiter`, `throttle`, `PreventRequestForgery` | throttle packages |
| Queues, caching | Batches, chains, `Queue::route()`, `#[Tries]`/`#[Backoff]`/`#[Timeout]`, unique and debounced jobs; `Cache::flexible()`, `Cache::touch()`, locks, `once()` | queue or memoization helpers |
| Health ping; local logs | `/up` route; `laravel/pail`, Boost log tools | log viewers for dev |
| Arch and mutation tests | Pest built-ins `arch()`, `--mutate` | separate arch-test tools |
| Pruning, soft deletes, signed URLs, scheduling, notifications (mail, database, broadcast), Concurrency, Process, Context | framework | equivalent packages |

## 2. Catalog by concern

### Auth and access

| Concern | Package (latest) | Needed when… | Notes / avoid | L13·8.4 |
| --- | --- | --- | --- | --- |
| Auth backend | **Baseline** (conditional) `laravel/fortify` 1.41 | The product has user login and no starter kit already ships it | Headless login, registration, reset, email verification, 2FA, passkeys. All Laravel application starter kits use it | ✅ |
| Roles and permissions | **Baseline** (conditional) `spatie/laravel-permission` 8.5 | ≥ 2 roles with different abilities, or abilities that admins edit at runtime | One role column + policies is enough below that. `teams` mode for per-tenant roles. Check permissions, never role names | ✅ |
| API tokens | *When needed* `laravel/sanctum` 4.3 | A mobile app or third-party client calls the API with tokens | Installed by `php artisan install:api` (also creates `routes/api.php`). Not needed for the Inertia web app (session auth). Set token expiry; the default never expires | ✅ |
| Social login | *When needed* `laravel/socialite` 5.31 | Sign-in with an external identity provider is specified | Community "Socialite Providers" for extra providers | ✅ |
| OAuth2 server | *When needed* `laravel/passport` 13.10 | We must issue OAuth2 tokens to third parties | Sanctum covers first-party clients | ✅ |
| Impersonation | *When needed* `lab404/laravel-impersonate` 1.7 | Support staff must act as a user | Audit-log every impersonation | ⚠️ slow release cadence |

### Data, domain and API

| Concern | Package (latest) | Needed when… | Notes / avoid | L13·8.4 |
| --- | --- | --- | --- | --- |
| DTOs | **Decision** `spatie/laravel-data` 4.23 | The architecture ADR adopts one class for validation, action input and output | Settle it with a short spike before the first feature. Don't mix it ad hoc with Form Requests + Resources | ✅ |
| PHP → TS types | **Decision** `spatie/laravel-typescript-transformer` 3.3 | Adopted with laravel-data, for typed Inertia props | Use v3 (laravel-data docs deprecate v2 support). Re-evaluate when Wayfinder 1.0 ships type generation (now beta `dev-next`; don't install) | ✅ |
| Query-string filters / sorts | *When needed* `spatie/laravel-query-builder` 7.3 | An API list needs operator filters (`filter[total][gte]`) or more filter/sort fields than a Form Request keeps readable (about 6+) | Default: allow-list `filter[…]`/`sort`/`include` in the Form Request and map to a criteria DTO (documented by free Scramble). With the package: an HTTP-layer query class (`laravel-api`); free Scramble does not document its params | ✅ PHP ^8.4 |
| State machines | *When needed* `spatie/laravel-model-states` 2.14 | A status has guarded transitions with side effects (e.g. ≥ 4 states with rules) | Otherwise use a plain enum cast plus a check in the action | ✅ PHP ^8.4 |
| Audit log | **Early** in money or regulated apps, else *when needed*: `spatie/laravel-activitylog` 5.1 | Admin, permission or money actions need a trail | Log business events from actions as well as model diffs. Add request IP and user agent as properties in one place. Never log secrets | ✅ PHP ^8.4 |
| Runtime settings | *When needed* `spatie/laravel-settings` 3.10 | Admins edit typed settings at runtime | Static values → `config/` + env | ✅ |
| Translatable fields | *When needed* `spatie/laravel-translatable` 6.15 | User or admin content must exist in ≥ 2 languages | UI strings belong in `lang/` | ✅ PHP ^8.4 |
| Model slugs | *When needed* `spatie/laravel-sluggable` 4.0 | Public URLs need unique, auto-updated slugs | Internal apps: IDs / ULIDs | ✅ |
| Tags | *When needed* `spatie/laravel-tags` 4.12 | Free-form tags across several models | A category enum or FK is simpler | ✅ |
| DB translations | *When needed* `spatie/laravel-translation-loader` 2.8 | Non-developers edit translations at runtime | File translations are the default | ✅ |
| API docs (OpenAPI) | **Baseline** (conditional) `dedoc/scramble` 0.13 `dev` | The project has a JSON API for other clients (item `laravel-api-docs`) | Static analysis of Form Requests and Resources: no annotations, docs never drift. A dev dependency: `scramble:export` writes `docs/api/openapi.json`, the published contract; UI `/docs/api` local only. Live production docs only by ADR (then `require` + a `viewApiDocs` gate). Pro (paid) adds laravel-data, query-builder and laravel-actions support | ⚠️ pre-1.0: `^0.13` locks the minor |

### Money and wallets

| Concern | Package (latest) | Needed when… | Notes / avoid | L13·8.4 |
| --- | --- | --- | --- | --- |
| Money math | *When needed* `brick/money` 0.15 | The first calculation on amounts (fees, splits, installments, conversion) | Explicit rounding, `allocate()`, ISO 4217 minor units (incl. 3-decimal currencies). Display only → `Number::currency()`. Never floats | ⚠️ pre-1.0: `^0.15` locks the minor |
| Wallets / balances | *When needed* `bavix/laravel-wallet` 12.1 | Users hold balances changed by deposits, withdrawals or transfers | Read its concurrency and locking docs and set the lock store before production. Domain rules: `secure-coding` financial-integrity | ✅ Laravel ^13 only |
| Subscriptions | *When needed* `laravel/cashier` 16.9 / `laravel/cashier-paddle` 2.8 | Subscriptions billed through Stripe or Paddle, and the provider serves the target market | Local gateways → a Saloon connector | ✅ |

### Files, media and documents

| Concern | Package (latest) | Needed when… | Notes / avoid | L13·8.4 |
| --- | --- | --- | --- | --- |
| Media on models | *When needed* `spatie/laravel-medialibrary` 11.23 | Files attach to models with collections or conversions (thumbnails, responsive images) | One file per row → `Storage` + a path column. Require ≥ 11.23.0 (advisories fixed). Brings `spatie/image`, so don't add `intervention/image` | ✅ |
| S3 storage | *When needed* `league/flysystem-aws-s3-v3` 3.35 | Files go to S3 or an S3-compatible store | Required by the `s3` disk driver | ✅ |
| PDF | *When needed* `spatie/laravel-pdf` 2.14 | The first generated PDF | Drivers: Browsershot, Gotenberg, Cloudflare, Chrome, WeasyPrint, DOMPDF. Arabic / RTL needs a Chromium driver: Browsershot needs Node, puppeteer and Chromium on the server and in CI; Gotenberg is a service. Surface that as an owner decision. `Pdf::fake()` in tests | ✅ |
| Excel / CSV | *When needed* `maatwebsite/excel` 4.0 | Styled or multi-sheet XLSX, RTL sheets, or validated / queued imports | Plain CSV export → native `response()->streamDownload()` + `fputcsv()`. The 3.x advisory doesn't affect 4.x | ✅ |

### Search and AI

| Concern | Package (latest) | Needed when… | Notes / avoid | L13·8.4 |
| --- | --- | --- | --- | --- |
| Search API | *When needed* `laravel/scout` 11.9 (`database` driver) | Several models or columns need one search API and §1 built-ins get repetitive | No server needed with the `database` driver | ✅ |
| Search engine | *When needed* Meilisearch + `meilisearch/meilisearch-php` 1.17 | Typo tolerance, relevance ranking or facets are required, or measured `whereFullText` latency misses the budget | The tokenizer documents Arabic normalization. Needs a server or Cloud: an infra row in the proposal | ✅ |
| LLM / semantic search | *When needed* `laravel/ai` 1.3 | An AI feature or vector search is specified | Check data residency before sending user data to a provider | ✅ |

### Communication and integrations

| Concern | Package (latest) | Needed when… | Notes / avoid | L13·8.4 |
| --- | --- | --- | --- | --- |
| Framework translations | **Baseline** (conditional) `laravel-lang/lang` 15.37 (`dev`) | Any UI locale other than English (e.g. Arabic validation messages) | `php artisan lang:add ar`, then `lang:update`. Publishes into `lang/`, where you own the files | ✅ via publisher 16.9 |
| Phone numbers | *When needed* `propaganistas/laravel-phone` 6.1 | A phone number is an identity or must be validated (E.164) | Validation rule, cast and formatting | ✅ |
| Push / chat / SMS channels | *When needed* `laravel-notification-channels/fcm` 6.2, `…/webpush` 13.0, `…/telegram` 8.0; `laravel/slack-notification-channel` 3.10, `laravel/vonage-notification-channel` 3.3 | That channel is specified | webpush needs Laravel ≥ 13.13. A local SMS gateway → custom channel + Saloon | ✅ |
| WebSockets | *When needed* `laravel/reverb` 1.12 | Updates must arrive faster than Inertia polling allows, or polling load is measurably costly | Frontend companion: `@laravel/echo-react` (npm) | ✅ |
| External API SDK | *When needed* `saloonphp/saloon` 4.5 + `saloonphp/laravel-plugin` 5.0 | An integration has ≥ 3 endpoints, an auth flow, or needs recorded fixtures | One or two calls → `Http` | ✅ |
| Incoming webhooks | *When needed* `spatie/laravel-webhook-client` 3.7 | We receive webhooks | Signature check, stored and queued processing | ✅ |
| Outgoing webhooks | *When needed* `spatie/laravel-webhook-server` 4.0 | We send webhooks to partners | Signed and retried | ✅ Laravel ^13, PHP ^8.4 |

### Security, ops and performance

| Concern | Package (latest) | Needed when… | Notes / avoid | L13·8.4 |
| --- | --- | --- | --- | --- |
| CSP headers | *When needed* `spatie/laravel-csp` 3.31 | Before the first production deploy | Nonces via `Vite::useCspNonce()` | ✅ |
| Spam on public forms | *When needed* `spatie/laravel-honeypot` 4.7 | Public, unauthenticated forms exist | Check its Inertia integration docs | ✅ |
| Production APM | *When needed* `laravel/nightwatch` 1.30 **or** `laravel/pulse` 1.8 | Before the first production deploy | Nightwatch is hosted (US/EU data centers, configure redaction); Pulse is self-hosted. One per app | ✅ |
| Redis queue dashboard | *When needed* `laravel/horizon` 5.50 | Queues move to Redis | Redis only | ✅ |
| Feature flags | *When needed* `laravel/pennant` 1.26 | Gradual rollout or per-user/tenant flags | — | ✅ |
| Health checks | *When needed* `spatie/laravel-health` 1.41 | Self-hosted ops need checks beyond `/up` | Managed platform + APM may cover it | ✅ |
| Backups | *When needed* `spatie/laravel-backup` 10.4 | Self-hosted DB without managed point-in-time recovery | — | ✅ PHP ^8.4 |
| Full-page cache | *When needed* `spatie/laravel-responsecache` 8.6 | Public anonymous pages with measured slow TTFB | Never on per-user pages | ✅ PHP ^8.4 |
| App server | *When needed* `laravel/octane` 2.23 | Profiling shows framework boot dominates response time | Requires stateless code | ✅ |
| Sitemap | *When needed* `spatie/laravel-sitemap` 8.2 | Public pages need SEO | — | ✅ PHP ^8.4 |
| Multi-tenancy | *When needed* `spatie/laravel-multitenancy` 4.3 | DB-per-tenant or tenant-switched container state is decided | Default: tenant FK + global scopes + policies + permission teams | ✅ |
| Admin panel | *When needed* `filament/filament` 5.11 | Internal CRUD back-office and no custom-designed admin UI | Adds a second UI stack (Livewire 4 + Blade) | ✅ |
| MCP server | *When needed* `laravel/mcp` 1.1 | App tools must be exposed to AI clients | Boost already uses it in dev | ✅ |

### Dev tooling and testing (`dev`)

| Concern | Package (latest) | Needed when… | Notes / avoid | L13·8.4 |
| --- | --- | --- | --- | --- |
| Static analysis, format | **Baseline** `larastan/larastan` 3 (+ the Pint strict-types config item) | Always | `laravel/pint` is a starter-kit standard, not a baseline install | ✅ |
| Browser / E2E | *When needed* `pestphp/pest-plugin-browser` 5.2 | The first critical journey | Companion: `playwright` npm package + browser download (infra row) | ✅ PHP ^8.4, Pest ^5.2 |
| Local debugging | *When needed* `laravel/telescope` 5.27 | Logs and Boost tools aren't enough | Register in `local` only | ✅ |
| Automated refactors | *When needed* `rector/rector` 2.8 + `driftingly/rector-laravel` 2.7 | Framework upgrade or bulk refactor | Own PR | ✅ |
| Unused / undeclared deps | *When needed* `icanhazstring/composer-unused` 0.9, `maglnet/composer-require-checker` 4.24 | Monthly hygiene | Pre-1.0 dev tools; fine for reports | ✅ |
| IDE model docs | *When needed* `barryvdh/laravel-ide-helper` 3.8 | IDE autocomplete on magic models is wanted | Larastan + typed code first | ✅ |

## 3. Overlaps resolved (one per concern)

Enforced monthly by `scripts/overlap-laravel.json` + `scripts/check-overlap.mjs`.

| Concern | Pick | Not | Why |
| --- | --- | --- | --- |
| Audit log | `spatie/laravel-activitylog` | `owen-it/laravel-auditing` | Business events from actions + model diffs |
| PDF | `spatie/laravel-pdf` | `barryvdh/laravel-dompdf` | Chromium drivers shape Arabic and handle RTL (dompdf doesn't). DOMPDF remains available as a driver |
| Spreadsheets | `maatwebsite/excel` | `spatie/simple-excel` | Superset (styling, RTL, validated and queued imports); native streaming covers giant CSVs |
| Money | `brick/money` | `moneyphp/money` | Shares `brick/math` with bavix/laravel-wallet; explicit rounding; allocation |
| Search engine | Meilisearch | Typesense | Both are Scout drivers; Arabic normalization documented. Never two engines |
| Tenancy | `spatie/laravel-multitenancy` | `stancl/tenancy` | Lean; stancl v4 still unreleased (stable 3.10) |
| APM | Nightwatch **or** Pulse | both | One per app; Telescope is local-only |
| Dev profiler | `laravel/telescope` | `fruitcake/laravel-debugbar` (renamed from `barryvdh/…`) | First-party; sees Inertia XHR |
| AI | `laravel/ai` | `prism-php/prism` | First-party; needed for vector search |
| Locale URLs | session / user-preference middleware | `mcamara/laravel-localization` | URL-prefix localization targets public Blade sites |
| API docs | `dedoc/scramble` | `knuckleswtf/scribe` | Infers schemas from Form Requests and Resources; no annotations |

## 4. Rejected or superseded (don't propose without new evidence)

| Package | Reason | Use |
| --- | --- | --- |
| `tightenco/ziggy` | Superseded by typed Wayfinder | `laravel/wayfinder` |
| `spatie/laravel-passkeys` | Fortify has passkeys | Fortify |
| `spatie/laravel-enum`, `bensampo/laravel-enum` | Native enums | enums + casts |
| `intervention/image` next to medialibrary | Second image library | `spatie/image` (via medialibrary) |
| `spatie/laravel-event-sourcing` | Architecture change; needs an explicit owner decision | actions + activity log |
| `vyuldashev/laravel-openapi` | Last release 2023-05; requires Laravel ≤ 10 | `dedoc/scramble` |
| `infinitypaul/idempotency-laravel` | Pulls in an APM agent | the `laravel-api` idempotency template |
| Laravel↔React i18n bridges (`laravel-react-i18n`, …) | Stale or little used | the frontend pack's i18n pick |
