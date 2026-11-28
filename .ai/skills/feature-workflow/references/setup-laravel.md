# Baseline: Laravel pack

## Contents
- Stack assumptions
- Items
- Notes per item (config snippets)

Setup items for the Laravel stack.
Every item that adds a package or file needs a one-line owner OK first.

## Stack assumptions: verify before relying on them

- Laravel 11 or newer: `php artisan --version`.
- PHP 8.2 or newer and Composer 2: `php -v`, `composer --version`.
- Pest is the test runner: `composer show pestphp/pest` (the kit's arch and action tests use Pest APIs).
- With the inertia-react pack, `package.json` has the scripts `check`, `types:check`, `test`,
  `lint:plugin-test` (its baseline adds them). Without it, drop the `npm` entries below.

## Items

| ID | Item | Needed by | Present when | Kind | Install / wire |
|---|---|---|---|---|---|
| laravel-http-mode | HTTP mode for forms: (a) action routes (default) or (b) Precognition with thin controllers + Form Requests | `laravel-architecture` (one mode, never mixed) | An ADR states the mode: `grep -ril precognition docs/decisions` | decision | Record it in the baseline ADR (`0002`). (b) adds `HandlePrecognitiveRequests` to form routes |
| laravel-actions-pkg | `lorisleiva/laravel-actions` | Action pattern | `composer show lorisleiva/laravel-actions` | runtime-dep | `composer require lorisleiva/laravel-actions` |
| laravel-larastan | `larastan/larastan` and a `phpstan.neon` | Static analysis in the verify command | `composer show larastan/larastan` and `test -f phpstan.neon` | dev-dep | `composer require --dev larastan/larastan`. Level per ADR (the highest level that passes) |
| laravel-phpstan-actions | PHPStan includes the actions extension | `[enforce: PHPStan actions extension]` (typed `::run()`) | `grep -q laravel-actions/extension.neon phpstan.neon` | config | [Note](#laravel-phpstan-actions) |
| laravel-pint-strict | Pint rule `declare_strict_types` | Arch rule "application code declares strict types" | `grep -q declare_strict_types pint.json` | config | [Note](#laravel-pint-strict). Repo-wide reformat in its own commit |
| laravel-arch-test | `tests/Unit/ArchTest.php` | `[enforce: arch test]` for actions, models, file size | `test -f tests/Unit/ArchTest.php` | file | Copy `.ai/skills/laravel-pest-testing/templates/ArchTest.php`; run `vendor/bin/pest --group=arch`; existing violations go in the proposal |
| laravel-method-length | The arch test "methods in app/ stay at or under 40 lines" | `laravel-architecture` (methods ≤ 40 lines) | `grep -q 'at or under 40 lines' tests/Unit/ArchTest.php` | file | A fresh template copy has it. An older `ArchTest.php` gets that test and the two API rules appended from the template. Existing violations go in the proposal: split now, or a time-boxed allow-list recorded in the ADR |
| laravel-strict-mode | `Model::shouldBeStrict(! app()->isProduction())` | No N+1, no silently discarded attributes (`laravel-architecture`) | `grep -rq shouldBeStrict app/Providers` (only `preventLazyLoading` = partial) | config | [Note](#laravel-strict-mode) |
| laravel-morph-map | `Relation::enforceMorphMap([...])` from day one | Generous relationships, morph aliases (`laravel-architecture`) | `grep -rq enforceMorphMap app/Providers` | config | [Note](#laravel-morph-map) |
| laravel-db-engine | Production database engine: PostgreSQL recommended for new projects, MySQL or MariaDB by choice. The ADR also records the tenancy model and any deviation from the schema defaults (bigint `id` + ULID `public_id`, no soft deletes) | `database-design` (engine-specific DDL, migration safety) | An ADR names the engine: `grep -rliE 'postgres\|mysql\|mariadb' docs/decisions` | decision | Record it in the baseline ADR (`0002`); set `DB_CONNECTION` in `.env.example` |
| laravel-test-determinism | `tests/Pest.php` with `LazilyRefreshDatabase`, `Http::preventStrayRequests()`, `Sleep::fake(syncWithCarbon: true)`; SSR off in tests | Determinism rules in `testing-strategy` | `grep -q preventStrayRequests tests/Pest.php` and `grep -q INERTIA_SSR_ENABLED phpunit.xml` | config | [Note](#laravel-test-determinism) |
| laravel-after-commit | Queued work waits for the transaction to commit | Side effects after commit | `php artisan config:show queue` shows `after_commit` true for the default connection | config | [Note](#laravel-after-commit) |
| laravel-stubs | `stubs/action.stub`, `stubs/pest.stub`, `stubs/pest.unit.stub`, all with `declare(strict_types=1)` | `make:action` and `make:test` output passes Pint and the arch test | `test -f stubs/action.stub` and `grep -q strict_types stubs/pest.stub` | file | Copy the three files from `.ai/skills/feature-workflow/templates/stubs/` to `stubs/` (new top-level folder: name it in the proposal) |
| laravel-security-baseline | Production settings, security headers middleware and its test, route-coverage test, dev-route CI check | `secure-coding` production baseline | `test -f app/Http/Middleware/AddSecurityHeaders.php` | config | Follow [Production baseline and snippets 1–4](../../secure-coding/references/stack-laravel.md#production-baseline) (link, don't copy) |
| laravel-fortify | `laravel/fortify` (headless login, reset, verification, 2FA, passkeys) | Auth rules in `secure-coding` | `composer show laravel/fortify`, or a starter kit already ships auth | decision → runtime-dep, only if the product has login | [Note](#laravel-fortify) |
| laravel-permission | `spatie/laravel-permission` | Authorization with ≥ 2 roles or runtime-edited abilities | `composer show spatie/laravel-permission` | decision → runtime-dep, only with ≥ 2 roles | [Note](#laravel-permission) |
| laravel-lang | `laravel-lang/lang` (framework strings per locale) | Translated validation, auth, pagination messages | `test -d lang/<locale>` for each non-English locale | decision → dev-dep, only for non-English UI (e.g. Arabic) | `composer require --dev laravel-lang/lang`, then `php artisan lang:add <locale>` (later `lang:update`) |
| laravel-i18n | Locale enum, `SetLocale`, shared `locale`/`dir`/`translations`, root `lang`/`dir` | Backend i18n (multi-locale products) | `test -f app/Enums/Locale.php` | decision (supported locales) | [stack-laravel-i18n.md](../../backend-architecture/references/stack-laravel-i18n.md) |
| laravel-api-setup | Sanctum (`php artisan install:api`), `PreferJsonForApi`, `throttleApi()` + an `api` limiter, 404 normalization, token expiry + `sanctum:prune-expired` schedule | `laravel-api` | `composer show laravel/sanctum` and `test -f routes/api.php` | decision → runtime-dep, only with a JSON API for other clients | `laravel-api` [setup reference](../../laravel-api/references/setup-auth-versioning.md) |
| laravel-browser-tests | `pestphp/pest-plugin-browser` + Playwright Chromium, a `Browser` suite, screenshots gitignored | Signed-in visual loop of `design-implementation`; one E2E test per critical journey (`testing-strategy`) | `composer show pestphp/pest-plugin-browser` | decision → dev-dep, required when `core-design-source` names a design file | `laravel-pest-testing` [browser setup](../../laravel-pest-testing/references/browser-tests.md) |
| laravel-api-docs | `dedoc/scramble` as a dev dependency; `docs/api/openapi.json` exported and checked in CI | API reference changes in the same change (`documentation`) | `composer show dedoc/scramble` and `test -f docs/api/openapi.json` | decision → dev-dep, only with a JSON API for other clients | [Note](#laravel-api-docs) |

Not part of the baseline (wire when first needed): `Actions::registerCommands()` once the
first action has a `$commandSignature`. Browser tests without a design file are proposed by
`laravel-pest-testing` with the first critical journey.

**`AppServiceProvider::boot()` stays a list of calls.** Kit snippets (strict mode, morph map,
password defaults, rate limiters, macros, Scramble, slow-query logging) each go in a private
`configure*()` method, so `boot()` stays under the 40-line method rule:

```php
public function boot(): void
{
    $this->configureModels();       // strict mode, morph map
    $this->configureRateLimiting(); // web, api, login limiters
    $this->configureDefaults();     // Password::defaults(), pagination, date handling
}
```

## Notes per item

### laravel-phpstan-actions

```neon
includes:
    - vendor/larastan/larastan/extension.neon
    - vendor/lorisleiva/laravel-actions/extension.neon
```

Projects without `phpstan/extension-installer` need the line explicitly. Without it,
`::run()` returns `mixed` and wrong arguments pass silently.

### laravel-pint-strict

```json
{ "preset": "laravel", "rules": { "declare_strict_types": true } }
```

Then run `vendor/bin/pint` once and commit the result separately. Run the full test suite
afterwards: strict types can surface hidden type juggling.

### laravel-strict-mode

```php
// app/Providers/AppServiceProvider.php → configureModels()
Model::shouldBeStrict(! $this->app->isProduction()); // lazy loading, discarded and missing attributes
```

Replace an existing `Model::preventLazyLoading(...)` line; `shouldBeStrict` includes it. Never
add `Model::automaticallyEagerLoadRelationships()`: autoloading runs before the lazy-loading
guard, so N+1 regressions stop failing.

### laravel-morph-map

```php
// app/Providers/AppServiceProvider.php → configureModels()
Relation::enforceMorphMap([
    'user' => User::class, // every model stored in a *_type column, package morphs included
]);
```

List every model that packages already store in `*_type` columns (Sanctum tokens, database
notifications, roles, media). Existing rows that hold class names need a data migration to the
aliases, listed in the proposal. Morph aliases are schema values: renaming one needs a data
migration too.

### laravel-api-docs

`composer require --dev dedoc/scramble`, then follow the `laravel-api`
[docs setup](../../laravel-api/references/testing-and-docs.md#api-docs-with-scramble). Add the
export to the `docs` script and a freshness step to CI:

```json
```

```yaml
      - run: php artisan migrate --force && php artisan scramble:export --path=docs/api/openapi.json && git diff --exit-code docs/api/openapi.json
```

`docs/api/openapi.json` is generated: add `docs/api/**` to the formatter ignore list
(`fmt.ignorePatterns`, see `inertia-react-fmt`) and to `.gitattributes`
(`linguist-generated=true`). The comments check never reads JSON.

### laravel-test-determinism

```php
// tests/Pest.php
pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->beforeEach(function (): void {
        Http::preventStrayRequests();          // every outbound call must be faked
        Sleep::fake(syncWithCarbon: true);     // retries and backoff without real waiting
    })
    ->in('Feature');
```

```xml
<!-- phpunit.xml → <php> -->
<env name="INERTIA_SSR_ENABLED" value="false"/>
```

If `config/inertia.php` hard-codes `'enabled' => true` under `ssr` (starter kits do), change
it to `'enabled' => (bool) env('INERTIA_SSR_ENABLED', true)` so the test env can switch SSR off.

### laravel-after-commit

```php
// config/queue.php → every connection the project uses (database, redis, sqs, …)
'after_commit' => true,
```

Queued jobs, listeners, mail, and notifications dispatched inside a transaction then wait for
the commit. Code that must run before the commit opts out with `->beforeCommit()`.

### laravel-fortify

`composer require laravel/fortify`, `php artisan fortify:install`, `php artisan migrate`. Enable
only the features the product needs in `config/fortify.php`. Render the auth pages with Inertia
(`Fortify::loginView(fn () => Inertia::render('auth/login'))`, and so on, in
`FortifyServiceProvider`). The published `app/Actions/Fortify/*` classes implement Fortify
contracts, not `AsAction`: add `->ignoring('App\Actions\Fortify')` to the arch test's action
rules (reason comment, recorded in the ADR), and keep business steps in kit actions they call.

### laravel-permission

`composer require spatie/laravel-permission`,
`php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`,
`php artisan optimize:clear`, `php artisan migrate`, then `use HasRoles;` on `User`. Policies
and `authorize()` check permissions (`$user->can('orders.cancel')`), never role names. The UI
receives abilities as shared props (the frontend pack's abilities recipe).
