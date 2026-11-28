---
name: backend-architecture
description: "Use when a backend design question needs depth: logic placement, action naming or splitting, DTOs, invariants, transactions, idempotency, events, API design, config. Entry: the pack skill (laravel-actions, laravel-api). Not for schema or tests."
---

# Backend Architecture

Every business operation is one **action**. Entry points (HTTP, CLI, queue, events,
scheduler) are thin adapters; dependencies point toward the domain. With a stack pack, the
pack skill is the entry point (`laravel-actions`, `laravel-api`) and this skill is the depth.
Packs may add `references/stack-*.md` here; read the ones present.

## Procedure

1. List the operations as VerbNoun actions. Search for existing ones first; extend before adding.
2. Define input (parameters or DTO), output, actor, and permission. Money moves? Read
   [financial-integrity](../secure-coding/references/financial-integrity.md).
3. Write the failing test (`testing-strategy`), then implement: authorize → invariants →
   one transaction → side effects after commit.
4. Wire each entry point thinly and name every route. Map domain errors centrally.
5. Schema changes follow `database-design`.

## Where does this code go?

| Code | Home | Never in |
|---|---|---|
| A business operation (writes, coordinates, side effects) | an action | controllers, jobs, listeners, commands, models, views |
| A rule about one entity's state (`isCancellable()`, `total()`) | model method or value object | an action duplicating it |
| A reusable query | query scope or query object | controllers, views |
| Input shape and format | the entry point (Form Request, validator) | the action's `handle()` |
| Permission | policy, called from the action's authorization hook | the UI only |
| Output shape (JSON, page props) | resource or presenter at the edge | the domain |
| Third-party integration | a client behind a contract | scattered HTTP calls |
| Session, rate limit, locale, tenancy | middleware | each action |

Transport hooks (`rules()`, `authorize()`, `asController()`, `asJob()`) belong to the edge
even inside the action class; the rules below apply to `handle()`.

## The action pattern

1. **One class = one business operation**, named VerbNoun (`CreateOrder`, `ListOrders`). No
   `Action`/`Service` suffix. A name that needs "And" is two actions.
2. **One public entrypoint**; helpers are private.
3. **Typed, transport-free input** (models, scalars, enums, DTO), never a request or job, so
   it runs from HTTP, CLI, queue, tests, and other actions.
4. **Domain output** (model, DTO, collection, paginator, or nothing); the edge maps it.
5. **Explicit actor** as an argument; no global "current user".
6. **Actions call actions** (a tree, no cycles); no abstract base class.
7. **Queries never write**: `List…`, `Show…` actions only read.
8. **Thin entry points**: validate shape, authorize, call **one** action, map the result.

Naming table, anti-patterns, enforcement: [references/layering-and-actions.md](references/layering-and-actions.md).

## Validation, authorization, DTOs

- Shape is validated at the edge. **Invariants** ("only pending orders can be cancelled",
  uniqueness, stock ≥ 0) live in the domain *and* the database (constraint, lock, atomic update).
- Every user-reachable action checks this actor on this resource, server-side, deny by
  default. Scheduled and queued runs have no user; don't fake one.
- A **DTO** for more than ~3 related fields or input built by several entry points:
  immutable, typed, built from validated data.

## Transactions, idempotency, events

- The action that owns the unit of work wraps its writes in **one transaction**; nothing slow
  or external inside it.
- Mail, jobs, webhooks, and cache busts dispatch **after commit** (outbox when they must
  never be lost).
- Anything that can run twice (retries, redelivery, double submit) is **idempotent**;
  concurrent state uses locks or atomic updates.
- A past-tense event (`OrderPlaced`) after commit when **other domains** react; if the
  operation is incomplete without step X, call X directly.

Mechanics: [references/transactions-events-idempotency.md](references/transactions-events-idempotency.md).
Request vs job: [performance-ux budgets](../performance-ux/references/backend-performance.md).

## Folder by domain

```
app/Actions/Orders/CreateOrder.php      (Laravel example)
app/Data/Orders/CreateOrderData.php
app/Models/Order.php
```

The domain is a business area (`Orders`, `Billing`), one level deep. New top-level folders
need owner approval.

## Backend i18n

- One list of supported locales (an enum with `direction()`); resolve per request: user
  preference, session or cookie, `Accept-Language`, default.
- Every user-facing backend string is translated by key (validation, flash, domain errors,
  mail, notifications, exports). Queued work uses the **recipient's** locale.
- Store neutral data (UTC, minor units, enum codes); format at the edge. Send the frontend
  `locale`, `dir`, and its translations. Wiring: the pack's `stack-*-i18n.md`.

## Feature flags

Each flag has an owner and a removal condition next to its definition, is checked at the edge
or at the start of the action, and is deleted with its dead branch once fully on.

## Splitting a class over 300 lines

| Oversized | Split into |
|---|---|
| Action | sub-actions per step; the parent orchestrates |
| Action full of guards | domain methods (`$order->assertCancellable()`), policies |
| Model | value objects and casts, scopes or a query builder, cohesive concerns (`HasLedger`) |
| Controller, command, listener, job | move the business logic into actions |
| Service with many methods | one action per public method |

Never `Part2`, `Helpers`/`Utils`, or traits that only pass the check.

## API design, errors, configuration

Plural-noun resources, standard status codes (201, 409, 422), one error format, every list
paginated with a deterministic order, additive-only changes in a version
([references/api-design.md](references/api-design.md)). Expected failures are named domain
errors mapped in one place; config through the config layer, never raw env in app code
([references/errors-and-configuration.md](references/errors-and-configuration.md)).

## Checklist

- [ ] Each operation is one VerbNoun action with a typed, transport-free entrypoint; entry points call one action.
- [ ] Shape validated at the edge; invariants in the domain and the database; actor authorized per resource.
- [ ] One transaction per unit of work; external side effects after commit; retried paths idempotent.
- [ ] User-facing backend text is translated; expired flags removed.
- [ ] No backend class over 300 lines.
