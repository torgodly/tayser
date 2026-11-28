# Stack add-on: Laravel

Which skill to load at each `feature-workflow` step with the Laravel pack. Load one only when
its condition holds. Boost skills: only when unsure of syntax. If
Boost disagrees with the kit, the `laravel-architecture` guideline wins.

## Load / Only when

| Step | Load | Only when |
| --- | --- | --- |
| A0 | an owner proposal ([Laravel baseline](setup-laravel.md)) | The arch test, PHPStan, strict mode, morph map is missing |
| Tier 2 | `secure-coding` + its [Laravel mechanics](../../secure-coding/references/stack-laravel.md) | Auth, roles, money, personal data, uploads, webhooks, secrets, API tokens |
| Orient | no skill: `php artisan route:list --except-vendor`, Boost `database-schema` | Always |
| Reuse | no skill: `app/Actions/{Domain}`, model relationships and scopes | Backend work |
| A4 | `package-first` ([Laravel catalog](../../package-first/references/catalog-laravel.md)) | A capability may need a package (check native first with `search-docs`) |
| Build | `laravel-actions` (entry point) | Any backend change. The project's first form: confirm the HTTP mode ADR |
| Build | `laravel-database` (entry point); `database-design` for a modeling decision it links to | A model, migration, column, index, relationship, factory, or seeder changes |
| Build | `laravel-api` (entry point) | `routes/api/`, an API controller, Form Request, or Resource changes |
| Tests | `laravel-pest-testing` | Backend tests beyond a simple feature test |
| A8 | `performance-ux` or the frontend pack's skill | Lists, queries, or slow work: query-count assertions, queue slow work `->afterCommit()` |
| Bug | no skill: Boost `last-error`, `read-log-entries`, `browser-logs` | Reproducing |

## Commands

| Purpose | Command |
|---|---|
| Format changed PHP files | `vendor/bin/pint --dirty --format agent` |
| Narrow test run | `php artisan test --compact --filter='cancels a pending order'` |
| Architecture rules only (incl. the 40-line method rule) | `vendor/bin/pest --group=arch` |
| Everything the verify step runs | `vendor/bin/pint --dirty`, `php artisan test --compact`, `npm run types:check`, `npm run check` |

A missing command is a an owner proposal item; list it under *Needs owner*, don't improvise.

## Final checklist rows

The entry skills' checklists apply (`laravel-actions`, `laravel-database`, `laravel-api`). Also:

| If you changed… | Also confirm |
|---|---|
| An action | `app/Actions/{Domain}/{VerbNoun}.php`, typed `handle()`, methods ≤ 40 lines, a summary line, a test in `tests/Feature/Actions/{Domain}/` |
| A route or page | Named route, HTTP mode per the ADR, policy check, explicit prop fields |
| A model or query | Both relationship sides; factory updated; eager loads; no lazy loading; pagination for lists |
| A migration | `foreignId()->constrained()` with a delete rule; expand → migrate → contract on populated tables; no destructive step without approval |
| Jobs, mail, notifications, events | Dispatched after commit; idempotent on retry |
| User-facing backend text | Translation keys in `lang/{locale}/` |
