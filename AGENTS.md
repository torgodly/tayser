<laravel-boost-guidelines>
=== .ai/engineering-kit/core/engineering-principles rules ===

# Engineering Principles

**Effort matches the task.** Tiny change (copy, rename, one small edit): just do it and run the related test. Normal change (a feature slice, a bug): a few-line plan, the entry skill, tests. Large or risky (new domain, money, auth, schema on live data): `feature-workflow` in full. Never slow a small task with ceremony.

Precedence: the owner's chat instructions > accepted ADRs and owner-requested `.ai/rules/` > this kit (pack over core) > vendor guidelines (e.g. Laravel Boost) > existing code patterns. New code follows the kit even where old code differs; don't refactor unrelated code. Where the kit is silent, follow the existing code and never add a second way.

`[enforce: …]` names the automatic check where one exists. If a tool or package a rule needs is missing, don't improvise a stopgap: propose it to the owner in one short message.

## Reuse, no near-duplicates

- Before writing a component, hook, action, query, or helper, search the code and installed packages. Extend before you add.
- NEVER copy-paste-and-tweak. Put variation into props/parameters, then a variant map, then composition. Extract on the second copy when both change for the same reason.

## File size

- Every hand-written file, tests included, is ≤ 300 lines; split by responsibility, never `part2` files. Exclusions (generated, migrations, data) live in `.ai/skills/feature-workflow/scripts/check-file-sizes.mjs`. [enforce: that script, `max-lines`]

## Design

- One reason to change per unit. UI renders, actions own business operations, controllers only translate I/O.
- No speculative abstraction, no unused options, no `utils`/`helpers` junk drawers. Names reveal intent.
- UI from Figma: `design-system-kit` builds the kit first, then `design-implementation` builds screens. Rebuild intent (semantic HTML, flex/grid, tokens, kit components); never copy layers or raw values. The design file is read-only: no Figma write tools unless the owner asks.

## Dependencies

- Non-trivial capability (roles, media, money, search, exports, i18n): check installed packages, then `package-first`.
- Never add, remove, or upgrade a dependency on your own. Approved = the owner approved it or named the package in chat.

## Security and data

- Validate input at the boundary, encode output, never build SQL, shell, or HTML from strings. Authorize every action on the server and scope data to the user or tenant.
- Secrets only in env; never log secrets, tokens, payment or personal data. No eval or weakened CSRF/CORS/TLS.
- Money in integer minor units, never floats. Writes that belong together run in one transaction. Retryable work is idempotent. Times in UTC.
- Money, auth, personal data, uploads, or admin surfaces: also follow `secure-coding`.
- Schemas follow `database-design`: NOT NULL by default, foreign keys with an explicit delete rule, indexes for real queries only.

## Errors and UX

- Never swallow an error. Users see actionable messages, never internals.
- Every async UI path has loading, empty, error, and success states. Every external call has a timeout.

## Agent boundaries

- Never delete, skip, or weaken a test to get green. Never bypass hooks. Never hand-edit generated files. Never disable a lint rule without approval (except a pack guideline's pre-approved hatch, with `-- <reason>`).
- Ask before: a new dependency, a destructive schema or data change, a public API or URL change, a new top-level folder. Otherwise decide sensibly and mention it.

## Done

Related tests green, `vendor/bin/pint --dirty` run on changed PHP, TypeScript and lint clean on changed frontend files, own diff reviewed.

=== .ai/engineering-kit/inertia-react/react rules ===

# React (Inertia v3 + TypeScript + Tailwind v4)

Applies to `resources/js/**`; entry point: `react-components`. Where Boost's `inertia-react-development` or `wayfinder-development` examples differ (layout default exports, `@/actions` imports, `keepAlive`), this file wins. Open Boost's inertia, tailwind, and wayfinder skills only when unsure of syntax; this overrides Boost's "IMPORTANT: Activate … when working with Inertia" lines.

- Baseline missing (translations, shadcn primitives, `lib/format.ts`, lint plugin)? Stop and propose it to the owner. Never hard-code copy or hand-roll a primitive as a stopgap.
- `pages/` holds only Inertia pages (default export). Everything else: `features/<domain>/`, `layouts/`, `components/`, `components/ui/`, `hooks/`, `lib/`, `types/`. Imports point down only; no cross-feature imports, no barrels. [enforce: `frontend/layer-boundaries`]
- Components: named `export function` in a kebab-case file of the same name, ≤ 120 lines. [enforce: lint]
- Primitives come from the project's shadcn registry (one library per project). Variants via `cva`; merge `className` last with `cn()`. A link styled as a button is `<Link className={buttonVariants()}>`, never a twin component.
- React 19: `ref` is a prop (no `forwardRef`); render `<Context value>`.
- React Compiler: no `useMemo`/`useCallback`/`memo`. Pre-approved hatch for precise control (effect deps, values passed to uncompiled library hooks, components the Compiler skips): disable `no-restricted-imports` on that import with `-- <reason>`. Render stays pure; never suppress a `react/*` rule. [enforce: lint]
- Server data = page props; never copy it into state or a store. Mutations: `<Form {...store.form()}>` (Wayfinder `formVariants`) or `useForm`, with named route imports from `@/routes/…`. Filters, sort, page: `router.get(url, query, { only: [...], preserveState: true, preserveScroll: true, replace: true })`.
- A store library (e.g. Zustand) needs owner approval and the store checklist in `frontend-architecture` → `state-management.md`.
- TypeScript `strict`; no `any`, no `!`; `type`, except `interface` for module augmentation. [enforce: lint, `tsc`]
- No user-facing literals: `t()` from `useTranslation('<feature>')`. Numbers, money, dates only via `lib/format.ts`. [enforce: `react/jsx-no-literals`]
- Logical Tailwind utilities only (`ms-`, `pe-`, `inset-s-`, `text-start`); colors from `@theme` tokens. [enforce: `frontend/logical-tailwind`, `frontend/no-arbitrary-colors`]
- Native controls, labelled; visible focus; targets ≥ 24 px; `motion-reduce:` respected. [enforce: `jsx-a11y`]

=== .ai/engineering-kit/laravel/laravel-architecture rules ===

# Laravel Architecture

These rules override Boost's `laravel-best-practices` and `testing-best-practices` where they differ: business logic always lives in an action (never a controller, service, or model); actions have no `Action` suffix and typed `handle()` parameters (no `array $data`); one named route per action instead of `Route::resource()` (JSON APIs: `apiResource()`, below); validation lives in `rules()` or a Form Request, never inline `$request->validate()`; action tests live in `tests/Feature/Actions/{Domain}/`. Playbook: `laravel-actions` (depth: `backend-architecture`).

- One business operation = `app/Actions/{Domain}/{VerbNoun}.php` (`php artisan make:action {Domain}/{VerbNoun} --pest`) using `AsAction`, never `final`. Controllers, jobs, listeners, commands and models only call actions. [enforce: arch test]
- `handle()` is the only public business method: typed arguments, explicit return type, returns data (never a response). No `Request`, `request()`, `auth()` or `session()` inside actions; pass the actor. [enforce: arch test, PHPStan actions extension]
- Methods in `app/` are ≤ 40 physical lines (declarative `rules()`, `casts()`, `toArray()` exempt). [enforce: arch test]
- One HTTP mode per project, recorded in an ADR, never mixed: (a) default: routes point at actions (`asController()`, `rules()`, `authorize()`); (b) Precognition: every form submission goes through a thin controller + Form Request calling `Action::run()`.
- JSON APIs for other clients, in every HTTP mode: `routes/api/{version}/*.php` required from `routes/api.php`, routes via `apiResource()->only()`; a Form Request for any input (policy, `#[FailOnUnknownFields]`; no input: `#[Authorize]`) → one `Action::run()` → API Resource. Playbook: `laravel-api`.
- Pages: `asController()` returns `Inertia::render()`; `handle()` returns the data. `Route::inertia()` only for public pages, local-only dev pages, or with `->middleware('can:…')`.
- Every user-reachable action authorizes the actor on the resource through a policy.
- Input with more than 3 fields, or built by several entry points, is a DTO in `app/Data/{Domain}`.
- Queries live in actions or model scopes, never in controllers, route closures or Blade. Models hold relationships, casts, scopes and state predicates, never orchestration.
- Schema: `foreignId('x_id')->constrained('table')` with an explicit delete rule (never `foreignIdFor()`); bigint `id` plus ULID `public_id`; no soft deletes by default; status is a string column cast to a backed enum. Playbook: `laravel-database`.
- Relationships are generous: every foreign key gets both sides, named for the domain and typed (`HasMany<Order, $this>`). Reach data through them (`$customer->orders()`, `whereBelongsTo()`), never raw `*_id` filters or plucked ID lists when a relationship exists. Morph map enforced.
- Inertia props, shared data and API responses send explicit fields (resources) and expose `public_id`, never whole models or the integer `id`.
- `Model::shouldBeStrict(! app()->isProduction())` stays on and `automaticallyEagerLoadRelationships()` stays off (no lazy loading, no silently discarded attributes); no N+1. [enforce: query-count tests]
- Writes that belong together run in `DB::transaction()`; jobs, mail, notifications and events dispatch after commit.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
