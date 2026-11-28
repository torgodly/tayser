# Layering and the action pattern (depth)

Contents: [Layers](#layers-and-allowed-dependencies) · [Anatomy](#anatomy-of-a-good-action-pseudo-code) ·
[Naming](#naming) · [Inputs](#inputs-parameters-vs-dto) · [Composing](#composing-actions) ·
[Queries](#queries) · [Anti-patterns](#anti-patterns-and-their-fixes) ·
[Folder variants](#folder-by-domain-variants) · [Enforcement](#enforcement)

```
 transport (HTTP route/controller · CLI command · queue job · event listener · scheduler)
      │  parse → validate → authorize → map to typed input
      ▼
 action  (one class = one business operation, VerbNoun, single public entrypoint)
      │  orchestrates
      ▼
 domain  (entities/models, value objects, enums, domain events, policies, domain errors)
      ▲
 infrastructure (DB, external APIs, mail, storage, queues) ── behind contracts at boundaries
```

## Layers and allowed dependencies

| Layer | Contains | May depend on | Must NOT depend on |
|---|---|---|---|
| Transport | routes, controllers, CLI commands, job/listener wrappers, schedulers, request validators, response mappers | application, domain | infrastructure internals, other entry points |
| Application | actions (use cases), DTOs | domain, contracts, other actions | transport (requests, responses, CLI I/O, sessions) |
| Domain | entities/models, value objects, enums, domain events, policies, domain errors, query scopes | other domain code | application, transport |
| Infrastructure | DB access details, API clients, mail/SMS/storage adapters | domain contracts | application, transport |

Frameworks blur domain and infrastructure on purpose (e.g. Laravel's Eloquent models are
both entity and persistence). Accept that; keep the **direction**: nothing in the domain
calls an action or reads the request.

## Anatomy of a good action (pseudo-code)

```text
class CancelOrder                                   // VerbNoun, one operation
    public handle(User actor, Order order, CancellationReason reason): Order
        authorize(actor, 'cancel', order)                // if run outside the HTTP hook
        transaction:
            order = lockForUpdate(order)                 // no double cancel
            if not order.isCancellable(): throw OrderNotCancellable(order)
            order.markCancelled(reason)                  // domain method owns the state change
        afterCommit: publish OrderCancelled(order)       // side effects after commit
        afterCommit: queue RefundPayment(order.payment)  // external call, idempotent per payment
        return order
```

Entry point (any transport) for the same action:

```text
POST /orders/{order}/cancellation  →  validate {reason: enum}  →  CancelOrder(actor, order, reason)
                                   →  303 redirect / 200 JSON  ;  OrderNotCancellable → 409/422
```

## Naming

| Kind | Pattern | Examples |
|---|---|---|
| Create/change state | `Verb` + `Noun` | `CreateOrder`, `UpdateProfile`, `ArchiveProject`, `RestoreProject` |
| Business verbs | domain verb | `PublishArticle`, `ApproveLoan`, `RefundPayment`, `AssignDriver` |
| Integrations | `Sync`/`Import`/`Export`/`Send` + noun | `SyncExchangeRates`, `ImportCustomers`, `SendWelcomeEmail` |
| Queries | `List`/`Show`/`Search`/`Calculate` + noun | `ListOrders`, `ShowOrder`, `SearchProducts`, `CalculateCartTotal` |
| Page/form endpoints | `Show` + form/page | `ShowCreateOrderForm`, `ShowDashboard` |

Avoid: `Handle…`, `Process…`, `Manage…`, `Do…`, `…Helper`, `…Manager`, `…Service` on use
cases. Vague verbs hide what the operation does.

## Inputs: parameters vs DTO

| Situation | Use |
|---|---|
| 1–3 values, obvious meaning (`Order $order`, `string $reason`) | typed parameters |
| > 3 related fields, or optional fields | DTO |
| Same input built by several entry points (HTTP + import + CLI) | DTO |
| Partial update (only provided fields change) | DTO with explicit "provided/optional" support, not nullable-means-unchanged |
| Money, dates, IDs with rules | value objects inside params or DTO |

DTO rules: immutable; constructed from **validated** data; no request object inside;
named `{Noun}Data` or `{VerbNoun}Data` (`CreateOrderData`); lives in `Data/{Domain}`.

## Composing actions

- Inject collaborator actions (constructor) or call their static runner; both must stay
  mockable in tests.
- A parent action may open the transaction that children join (nested transactions become
  savepoints in most databases). Children must not commit or swallow errors on their own.
- Keep the call tree shallow (≤ 3 levels). Deeper trees signal a missing domain method.
- No cycles. If A needs B and B needs A, extract the shared part into C or a domain method.
- Never call an entry point (controller, command) from an action.

## Queries

- Small reads inside an action are fine (`$order->items`). Reusable filters belong in a
  query scope or query object, named by intent (`overdue()`, `visibleTo($user)`).
- Query actions (`ListOrders`) return data (paginator, collection, DTO). The entry point
  formats it (page props, JSON resource).
- Always: explicit columns when large, eager-loading to avoid N+1, deterministic order,
  pagination for lists (see `performance-ux` backend reference).

## Anti-patterns and their fixes

| Smell | Why it hurts | Fix |
|---|---|---|
| Fat controller/handler with business rules | logic not reusable from CLI/queue; hard to test | move into an action; controller maps I/O |
| `OrderService` with 20 methods | grows forever; every change touches it | one action per method |
| Action takes the request object | unusable from jobs/CLI/tests | map request → typed params/DTO at the edge |
| Action returns an HTTP response | couples domain to transport | return domain data; edge maps it |
| `AbstractAction` with template hooks | hidden control flow, fragile base class | composition: call shared actions |
| Copy of an action with one changed line | near-duplicate | parameter, strategy object, or shared sub-action |
| Business logic in model events/observers | invisible side effects, ordering bugs | explicit calls in the action; events for other domains |
| Global "current user" inside the action | breaks queue/CLI, hides the actor | pass `actor` explicitly |
| Validation inside the action duplicating the edge | two sources of truth | shape at edge, invariants in domain |
| Repository wrapping the ORM 1:1 | ceremony without benefit | use the ORM + scopes; add a contract only at external boundaries |

## Folder-by-domain variants

```text
Framework app (default, Laravel shown)  Modular monolith (only with owner approval)
app/Actions/Orders/CreateOrder          modules/Orders/Actions/CreateOrder
app/Data/Orders/CreateOrderData         modules/Orders/Data/CreateOrderData
app/Models/Order                        modules/Orders/Models/Order
app/Policies/OrderPolicy                modules/Orders/Policies/OrderPolicy
```

Start with the framework default. Move to modules only when a domain is large enough to
own its models, routes, and tests, and the owner approves the new top-level folder.

## Enforcement

Each rule names its check as `[enforce: <check>]`. If a check is missing, mention it; an owner proposal
installs it.

| Rule | Check |
|---|---|
| Actions live in `Actions/{Domain}`, use the action base, have the entrypoint method | `[enforce: arch test]` |
| Only the entrypoint and framework hooks are public | `[enforce: arch test on public methods]` |
| Domain/models never depend on actions or transport | `[enforce: arch test on dependencies]` |
| No request/session/auth globals inside actions | `[enforce: arch test on used functions/classes]` |
| Action call sites pass the right argument types | `[enforce: static analysis with the actions extension]` |
| ≤ 300 physical lines per backend file | `[enforce: file-size check]` |
