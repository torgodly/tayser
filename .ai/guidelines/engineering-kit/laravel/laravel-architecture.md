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
