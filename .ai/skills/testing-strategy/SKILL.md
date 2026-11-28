---
name: testing-strategy
description: "Use when deciding what to test, at which layer, and how much: regression placement, unit vs feature vs component vs end-to-end, coverage reports, optional mutation runs, flaky tests, arch tests. Entries: laravel-pest-testing, react-testing. Not for test syntax."
---

# Testing Strategy

Decides **what** to test, **where**, and **when it is enough**. Pack skills give the syntax
and are the entry point (Laravel: `laravel-pest-testing`; Inertia + React: `react-testing`).
Packs may add `references/stack-*.md` here; read the ones present.

## Procedure

1. List the behaviours: acceptance criteria plus each decision in the code (branch,
   validation, authorization, calculation).
2. Pick a layer for each (§1). Write the test first when the behaviour is clear and see it
   fail for the expected reason. Bugs: regression test first
   ([debugging.md](../feature-workflow/references/debugging.md)).
3. Implement, run the narrowest tests, then the relevant suite and the verify command.

Portfolio: a **testing trophy**: static and architecture checks at the base, feature tests as
the bulk, unit tests for pure logic, a few end-to-end tests for critical journeys
([references/test-portfolio.md](references/test-portfolio.md)).

## 1. Choose the layer

The **lowest layer that exercises the behaviour through a public interface with realistic
collaborators**.

| The behaviour lives in… | Test it with |
| --- | --- |
| A pure function or value object | Unit test (dataset of cases) |
| A business operation (action) | Test calling the action directly, real test database |
| Routing, auth, validation, serialization, redirects | Feature/endpoint test |
| A reusable component or hook with interaction or state | Component test |
| A page that only composes components and server data | Endpoint test of the data contract |
| A journey across pages, JS, and server | End-to-end test, critical journeys only |
| A structural rule ("X never depends on Y") | Architecture test or lint rule |

Keep the full case matrix in the lower layer and **one** wiring case in the higher layer.

## 2. What must be tested

| Trigger | Required tests |
| --- | --- |
| Action | Happy path; each business-rule failure; side effects asserted; nothing happens on failure |
| Endpoint | Happy path (response **and** persisted state); guest; one refused role; validation messages; other tenant → not found |
| Bug fix | A regression test that failed for the reported reason |
| Critical journey | One end-to-end happy path and its key failure path (`docs/quality.md`) |
| Reusable component or hook | Interactions, states (loading, empty, error, disabled), accessible name |
| New structural rule | An architecture test or lint rule in the same change |

Matrices and journey selection: [references/what-to-test.md](references/what-to-test.md).

**Not:** framework behaviour, private methods, render counts, CSS classes, generated code,
vendored primitives, whole-page snapshots, the same defect at two layers.

## 3. Writing each test

- One behaviour per test, named result + condition: `rejects a refund larger than the paid amount`.
- Arrange, Act, Assert; one Act; no `if`, loops, or try/catch (use a dataset).
- Assert literal values and the complete result of a write: response, state, side effects.
- Data from factories with named states, created in the test; each test passes alone, in any
  order, and in parallel.
- Query UI like a user: role, label, text.

## 4. Determinism

No real network (fake each endpoint), frozen clock and pinned locale where time is read,
seeded randomness when asserted, fake timers instead of sleeps, fresh database per test, and
wait by condition, never a fixed delay. Flaky-test procedure:
[references/determinism-and-flakiness.md](references/determinism-and-flakiness.md).

A flaky test gets a root-cause fix; if it blocks others, skip it with an issue link and an
expiry ≤ 14 days. Never blind retries, longer timeouts, or deletion.

## 5. Coverage, mutation, speed

- **Coverage is report-only.** It runs as its own CI step, never in the verify command, and
  never fails the build. Use the report to find untested decisions. An assertion-free test
  written to raise the number is a defect.
- **Mutation testing is optional:** run it on demand on money or permission code when you
  doubt a test's strength. A surviving mutant is a missing assertion.
- **Speed:** affected tests locally < 30 s; full PR pipeline ≤ 10 min.


## 6. Missing runner or structural rule

- No runner for the layer (component, browser): test at the nearest installed layer, note
  "<layer> test pending" in the report, and propose the runner once to the owner.
  Never hand-roll a harness.
- A structural MUST/NEVER (dependency direction, naming, location, file size) gets an
  architecture test in the same change
  ([test-portfolio.md](references/test-portfolio.md#architecture-tests)).

## Checklist

- [ ] Each changed behaviour has a test at the §1 layer; actions and endpoints meet §2.
- [ ] Each bug fix has a regression test that failed before the fix.
- [ ] Tests are deterministic and pass alone, in any order, and in parallel.
- [ ] No test was deleted, skipped, weakened, or retried to get green.
- [ ] New structural rules have an architecture test or lint rule.
