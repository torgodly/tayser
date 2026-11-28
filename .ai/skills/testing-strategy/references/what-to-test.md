# What to Test: matrices and journeys

Contents: Use case / action matrix · Endpoint matrix · UI component and hook matrix ·
Critical user journeys (register) · Bug → regression test · What not to test

Use these matrices when planning a slice. Each row is one test (or one dataset row). Skip
a row only when it cannot apply, and say why in the plan.

## Use case / action matrix

| Case | Assert |
| --- | --- |
| Happy path | Return value, persisted state, each side effect (event, job, mail, notification, external call) |
| Each branch | The branch-specific outcome |
| Each business-rule failure (insufficient balance, wrong status, limit reached) | The domain error **and** that nothing was persisted or dispatched |
| Boundaries (0, 1, max, max + 1, empty list, exact limit) | The value at and just past each boundary |
| Idempotency (for anything retried: jobs, webhooks, payments) | Running twice has the effect of running once |
| Concurrency-sensitive writes | Locking or unique constraint behaviour, when the rule demands it |
| Authorization inside the use case (if it owns it) | Refused actor gets the domain error; allowed actor succeeds |

Call the use case directly with real collaborators and a real test database. Fake only
the process boundaries.

## Endpoint matrix

| Case | Assert |
| --- | --- |
| Valid request | Status/redirect, response body or page props, persisted state, side effects |
| Unauthenticated | The app's real behaviour (redirect to sign-in for pages, 401 for APIs) |
| Authenticated but not allowed | One refused role → 403 (or 404 to hide existence) |
| Other tenant's / user's record | 404, and the record is untouched |
| Each validation rule | The user-visible message for that field; nothing persisted |
| Empty payload | All required-field messages at once |
| Unexpected extra fields | They are ignored (no mass assignment of protected attributes) |
| Route constraints | Invalid IDs/slugs → 404 |
| Serialization contract | Exact keys of the payload sent to the client; no secrets or internal fields |

Put the **full permission matrix** (every role × every ability) in policy/authorization
tests, and keep one refused-role test at the endpoint to prove the check is wired.

## UI component and hook matrix

| Case | Assert (from the user's point of view) |
| --- | --- |
| Renders with required props | Accessible role and name exist |
| Each variant that changes behaviour | The behaviour, not the CSS class |
| Interaction (click, type, keyboard) | Resulting visible state or emitted callback with arguments |
| States: loading, empty, error, disabled, success | Each state's visible output and that controls are disabled when they should be |
| Keyboard path | Tab order, Enter/Space/Escape behaviour for interactive widgets |
| Right-to-left and translations (if the product needs them) | Direction-aware layout logic and translated labels where logic depends on them |
| Hook state transitions | Each transition and its returned value |

Do not unit-test a page that only composes tested components and server data: test its
data contract at the endpoint and cover it in an E2E journey if it is critical.

## Critical user journeys

A journey is **critical** if breaking it loses money, data, trust, or blocks the main job
of the product. Typical set (5–15 total):

- sign up, verify, sign in, reset password;
- the primary create flow of the product (create order, submit request, publish item);
- payment or checkout, refund;
- permission-sensitive flows (admin approves, user cannot see another's data);
- the main search/browse flow;
- language/direction switch when the product is multilingual or right-to-left.

### Journey register

Keep the register in `docs/quality.md`, one row per journey:

| Journey | Steps (short) | E2E test | Failure path covered | Status |
| --- | --- | --- | --- | --- |
| Checkout | cart → address → pay → confirmation | `tests/Browser/CheckoutTest` | payment declined | done |
| Refund | order → refund → confirmation | — | over-refund rejected | pending: browser runner not installed (covered by feature tests) |

Rules:
- Each journey has exactly one E2E happy-path test and one for its most important failure.
- Each E2E test also asserts no JavaScript errors and no serious accessibility issues on
  the pages it visits, where the tool supports it.
- Adding a journey requires a register row in the same change.
- Without an installed E2E runner, cover the journey at the nearest installed layer and
  mark the row "pending" (the skill's §6).
- Edge cases of a journey belong in feature/component tests, not in more E2E tests.

## Bug → regression test

1. Reproduce at the lowest layer that shows the bug through public behaviour.
2. Name the test after the correct behaviour (`does not double-charge when the webhook
   is retried`), not the ticket number. Link the ticket in metadata if the tool allows it.
3. Run it before the fix and confirm the failure message matches the bug.
4. Fix, then keep the test forever. It is now part of the spec.

Placement details: [debugging.md](../../feature-workflow/references/debugging.md).

## What not to test (expanded)

| Don't test | Because | Instead |
| --- | --- | --- |
| That the framework saves, routes, or validates | The framework's own tests cover it | Test **your** configuration through behaviour |
| Private methods | They are implementation | Test through the public use case |
| A rules array or config array as text | Restates the declaration | Send invalid input; assert the message |
| CSS classes and exact markup | Breaks on restyle, proves nothing to users | Role, name, text, state |
| Generated code (typed route helpers, API clients) | Generator is tested upstream | Regenerate in CI; type-check usage |
| Vendored UI primitives | Upstream tests them | Test your composition of them |
| Getters/setters with no logic | No decision to protect | Nothing |
| Every combination at every layer | Duplicate failures, slow suite | Matrix low, one wiring case high |
