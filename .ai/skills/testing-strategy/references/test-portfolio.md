# Test Portfolio: layers, trade-offs, anti-patterns

Contents: The kit's portfolio · Layer guide · Test doubles · Anti-patterns · Architecture tests

The kit uses a **testing trophy**: in a full-stack framework an in-process feature test with a
fast test database costs barely more than a unit test and catches far more.

## The kit's portfolio

| Layer | Proves | Share of tests | Budget per test |
| --- | --- | --- | --- |
| Static: types, lint, format | Whole error classes cannot happen | Always on | seconds for all |
| Architecture tests | Structural rules hold (layers, naming, forbidden calls, size) | One test per guideline rule | < 5 s for all |
| Unit | Pure logic: calculations, parsing, value objects, formatters | Where logic is pure | < 10 ms |
| **Integration / feature** | A use case or endpoint works end to end on the server | **The bulk (~60–70 %)** | < 100 ms (flag > 500 ms) |
| Component | A reusable UI unit behaves correctly from the user's view | Components and hooks with logic | < 100 ms |
| End-to-end (real browser) | A critical journey works across the whole stack | 5–15 journeys | < 10 s |

## Layer guide

| Layer | Use real | Replace with a fake | Typical defects caught |
| --- | --- | --- | --- |
| Unit | The unit and its value objects | Nothing, or a hand-written stub | Wrong formula, off-by-one, bad parsing |
| Integration (use case) | Framework, DB, validation, authorization | Network, mail, queue, clock, payment gateway | Wrong query, missing transaction, wrong side effect |
| Feature (endpoint) | Router, middleware, sessions, serialization | Same as above | Missing auth check, wrong status, validation message, leaked field |
| Component | Component tree, DOM, user events | Server calls, router navigation | Wrong state transition, inaccessible control, broken keyboard flow |
| E2E | Everything, in a real browser | External third-party services | Broken JS bundle, broken journey across pages, console errors |

## Test doubles, in order of preference

1. **Real implementation** (including the test database). Default.
2. **Framework fake** that keeps the real code path and records calls (e.g. Laravel
   `Mail::fake()`, `Queue::fake()`, `Http::fake()`).
3. **Hand-written fake** of a project interface (in-memory repository, fake gateway).
4. **Mock/spy** only for a boundary that leaves the process or is nondeterministic, or to
   isolate a collaborator whose own tests already cover it.

Never mock the database layer or the unit under test. A test that only asserts mocks were
called proves the mocks, not the product.

## Anti-patterns

| Anti-pattern | Symptom | Fix |
| --- | --- | --- |
| Ice-cream cone | Most coverage from slow E2E or manual QA | Push cases down to feature/integration; keep E2E for journeys |
| Mock everything | Tests pass while the app is broken; every refactor breaks tests | Use real collaborators and framework fakes |
| Test per method | `testHandle`, `testStore` mirror the class layout | One test per behaviour, named after the outcome |
| Assertion-free tests | Test only checks "no exception" or a status code | Assert response, state, and side effects |
| Shared fixtures | Tests fail when run alone or in another order | Each test builds its own data with factories |
| Logic in tests | `if`/loops inside a test body | Datasets/tables; one case per row |
| Snapshot dumping | Huge snapshots approved without reading | Assert specific facts; snapshot only small, stable output |
| Duplicate layers | Same matrix in unit, feature, and E2E | Matrix in the lowest layer, one wiring case above |
| Sleeping | `sleep(2)` / fixed waits | Fake timers; wait for a condition |

<a name="architecture-tests"></a>
## Architecture tests

Architecture tests turn structural rules into failing tests, so the rules survive new
contributors and AI agents. They read code (namespaces, imports, declarations) instead of
running it, so they are fast and deterministic.

### Rule-to-check mapping

For each MUST/NEVER rule in a guideline, record the check next to it as `[enforce: …]`
and implement it with the cheapest tool that can express it:

| Rule type | Example rule | Typical check |
| --- | --- | --- |
| Dependency direction | Domain code never imports the HTTP layer | Arch test `not->toUse(...)` / dependency-cruiser rule |
| Location | Business operations live in `Actions/` and use the action base | Arch test on namespace + trait/base class |
| Naming | Controllers end in `Controller`; actions are verb-noun without suffix | Arch test suffix/prefix rule |
| Forbidden calls | No debug output, no `eval`, no weak randomness | Arch preset / linter `no-restricted-*` |
| Size | Source files ≤ 300 lines | Arch line-count rule / linter `max-lines` |
| Types | Strict types, no implicit `any` | Arch strict-types rule / compiler `strict` |
| Test hygiene | No focused or skipped tests committed | Linter rule (e.g. `no-focused-tests`) / CI flag |

Examples by ecosystem (labelled, not prescribed): PHP: Pest `arch()`; JS/TS:
dependency-cruiser, ESLint/Oxlint `no-restricted-imports`; JVM: ArchUnit; .NET:
NetArchTest.

### Rules for architecture tests

- One test per rule, described in the rule's words, so a failure reads like the guideline.
- Run them in the fast lane: before the slow suites, on every commit.
- Fix violations in the code. An exception is an explicit ignore of a named class or
  namespace, with a comment that gives the reason and the owner's approval.
- Never write an architecture test that only restates one class; they guard directories
  and conventions.
- Keep the arch test file(s) under the project's size limit by grouping rules by concern.
