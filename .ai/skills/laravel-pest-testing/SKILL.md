---
name: laravel-pest-testing
description: "Use when writing Laravel tests with Pest 5 for kit cases: architecture rules (tests/Unit/ArchTest.php, arch failures), testing laravel-actions (run, shouldRun, partialMock), feature tests for action routes with Inertia assertions, browser journeys, coverage reports, optional mutation runs, parallel CI. Builds on Boost testing-best-practices. Not for React tests or test policy."
---

# Laravel Pest Testing

Entry point for tests in Laravel projects. What to test and at which layer:
[testing-strategy](../testing-strategy/SKILL.md). Assertions, fakes, factories, naming:
Boost's `testing-best-practices`. Kit rules win where they differ: action tests live in
`tests/Feature/Actions/{Domain}/`, and critical journeys get a browser test.

Assumes Pest 5, laravel-actions 2.x, inertia-laravel 3.x, and `tests/Unit/ArchTest.php`. If
something is missing, test at the nearest installed layer and propose it to the owner.

| Task | Do | Details |
| --- | --- | --- |
| New or changed action | One file per action; `describe('handle')` matrix through `::run()` with factories; fake only what leaves the process; one `describe` per entry point | [testing-actions.md](references/testing-actions.md) |
| Action route or Inertia page | Guest, one refused role, other tenant → 404, each `rules()` message, happy path with props contract | [feature-tests.md](references/feature-tests.md) |
| New structural rule | §1 "Add a rule" | [arch-rules.md](references/arch-rules.md) |
| An arch test fails | §1 table | [arch-presets.md](references/arch-presets.md) |
| Critical journey | Browser test: happy path + key failure, `assertNoSmoke()`, `assertNoAccessibilityIssues()` | [browser-tests.md](references/browser-tests.md) |

## 1. Architecture rules

[templates/ArchTest.php](templates/ArchTest.php) is installed by an owner proposal as
`tests/Unit/ArchTest.php`, with the Pint rule `declare_strict_types`. Run: `vendor/bin/pest --group=arch`.

**Add a rule** when a guideline gains a structural MUST/NEVER:
1. One `arch('<the rule in words>')` test; the description is the failure message.
2. Target `App\...` only: vendor namespaces as targets pass vacuously (as dependencies they work).
3. Run it green, break it once on purpose to see the failure, revert.
4. Tag the guideline line `[enforce: arch test "<description>"]`.

| Arch test fails because | Do |
| --- | --- |
| New code breaks the rule | Fix the code (move, rename, extract an action) |
| The rule is wrong for a whole category | Propose the change; update guideline and test together |
| One justified exception | `->ignoring(SomeClass::class)` with a reason comment |

Never delete a rule, add a broad `ignoring('App')`, or skip the `arch` group.

**Presets:** `php()`, `security()`, and `laravel()->ignoring('App\Actions')`; never `strict()`
or `relaxed()`. **Gotchas:** empty namespaces pass; `toHaveLineCountLessThan(301)` means
≤ 300 lines; `ignoring()` on a preset relaxes all its rules; Mockery cannot mock `final`, so
actions are never `final`.

## 2. Actions, routes, pages

- Test each action directly: `CreateOrder::run(...)` with factories and the real test
  database. Invoke via `::run()`, `::make()`, or injection; `new` bypasses fakes.
- Never fake the action under test. Only `partialMock()` survives a route
  ([testing-actions.md](references/testing-actions.md)).
- Queued actions: `X::assertPushed()`, not `Queue::assertPushed(X::class)`.
- Route tests prove wiring; the matrix stays in `handle`. Inertia:
  `assertInertia(fn (AssertableInertia $page) => $page->component('orders/show')->where(...)->missing(...))`.

## 3. Commands and CI

| Goal | Command |
| --- | --- |
| Narrow run while coding | `php artisan test --compact --filter='creates a pending order'` |
| Full suite (verify command's test step) | `vendor/bin/pest --ci --parallel` (no coverage) |
| Coverage report (CI, needs PCOV or Xdebug) | `vendor/bin/pest --ci --parallel --coverage` (report-only, no `--min`) |
| Optional mutation run on demand | `vendor/bin/pest --mutate --parallel --class='App\Actions\Billing'` |
| Ten slowest tests | `vendor/bin/pest --profile` |
| Reproduce a flake | `vendor/bin/pest --filter='…' --repeat=50` / `--order-by=random` |
| Time-balanced shards | `vendor/bin/pest --update-shards`, commit `tests/.pest/shards.json`, then `--shard=1/4` |

Kit-installed tooling is excluded from coverage in `phpunit.xml` `<source><exclude>`.
Never `->flaky()`, `--retry`, or `->skip()` to get green.

## Checklist

- [ ] Arch tests pass; new structural rules have tests; no new `ignoring()` without a reason.
- [ ] Each action has `tests/Feature/Actions/<Domain>/<Action>Test.php` with a `handle` matrix and a block per entry point.
- [ ] Actions invoked via `::run()`/`::make()`/injection, never faked under test, never `final`.
- [ ] Route tests cover guest, refused role, validation messages, happy path; sensitive props asserted `missing()`.
- [ ] Critical journeys have browser tests, or are marked "pending" in `docs/quality.md`.
