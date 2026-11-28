# Transactions, side effects, idempotency, events (depth)

This file covers the **mechanics**. The money domain rules (minor units per currency,
ledgers, limits, provider webhooks) live in
[financial-integrity](../../secure-coding/references/financial-integrity.md).

## Transactions

| Rule | Why |
|---|---|
| The action that owns the unit of work wraps all of its writes in one transaction | partial writes corrupt state |
| Keep transactions short: no HTTP calls, file uploads, sleeps, or user waits inside | long transactions hold locks and exhaust connections |
| Read-modify-write on shared rows uses a row lock (`SELECT … FOR UPDATE`) inside the transaction, or an atomic update (`UPDATE … SET stock = stock - 1 WHERE stock > 0`) | prevents lost updates |
| Nested actions join the outer transaction (savepoints); they never commit independently | one unit of work, one outcome |
| Let exceptions propagate out of the transaction block so it rolls back; never catch and continue inside it | a swallowed error commits half the work |
| Handle deadlocks with a bounded retry of the **whole** transaction (frameworks offer an attempts argument) | deadlocks are normal under load |

## Side effects after commit

Anything another process or system observes must happen only after the data it depends
on is committed:

| Effect | After-commit mechanism (Laravel examples in the pack) |
|---|---|
| Queued job | dispatch with "after commit" (or connection-level `after_commit`) |
| Domain event with queued/remote listeners | event marked "dispatch after commit" |
| Email/SMS/push | queue it after commit |
| Cache invalidation, search index update | after commit (or the reader sees stale/missing rows) |
| Outbound webhook / external API call | queued job after commit, or the outbox pattern below |

If a side effect **must not be lost** even if the process crashes right after commit
(payments, ledgers, integrations with SLAs), use the **transactional outbox**: write an
outbox row in the same transaction, and a worker delivers it at-least-once and marks it
sent. Consumers must then be idempotent.

## Idempotency

Assume every retried path runs more than once: queue retries, worker crashes after the side
effect, webhook redelivery, double-clicks, mobile network retries.

| Technique | Use for |
|---|---|
| Unique constraint + "insert or ignore"/upsert | natural keys (one invoice per order per month) |
| Idempotency key stored with the result; replay returns the stored result | client-initiated POSTs that create money/side effects (`Idempotency-Key` header, IETF draft; Stripe-style) |
| State-machine guard (`if order.isPaid(): return`) inside a lock | transitions that must happen once |
| Unique jobs (one queued instance per key) | expensive recomputations, sync jobs |
| Debounced jobs (last call within a window wins) | "recalculate after edits" bursts |
| Processed-message table keyed by external event ID | inbound webhooks |

Rules:
- The idempotency key is scoped (per user/tenant + endpoint) and expires (e.g. 24 h).
- The second request with the same key but a different payload is a 422, not a replay; a retry while the first is still processing is a 409 (IETF Idempotency-Key draft).
- Never rely on the frontend disabling a button as the only protection.

## Concurrency and locks

| Problem | Tool |
|---|---|
| Two requests update the same row | row lock in transaction, or optimistic locking (version column → 409 on mismatch) |
| Only one worker may run a task at a time | distributed lock with a lease longer than the task |
| Counter/stock decrement | atomic conditional update; check affected rows |
| Uniqueness under concurrency | database unique index (validation alone races) |

## Domain events

- Name events in the past tense after a business fact: `OrderPlaced`, `PaymentFailed`.
- Payload: identifiers and the minimum stable data; consumers re-load what they need.
- Publish from the action **after commit**; never from inside model persistence hooks for
  business flows (hidden ordering, fires during seeding and tests).
- Use events for **other domains'** reactions (notify, analytics, projections). If the
  operation is incomplete without step X, call X explicitly.
- Each listener is an entry point that calls one action, and must be idempotent when queued.
- Do not chain events into hidden workflows longer than one hop; model a multi-step
  process explicitly (an orchestrating action or a job chain/batch).

## Background work

- Which work stays in the request and which moves to a job follows the
  [performance-ux budgets](../../performance-ux/references/backend-performance.md). Respond
  immediately and show progress or optimistic state.
- Jobs carry identifiers or serializable DTOs, never live connections, closures, or request objects.
- Every job declares timeout, retries, and backoff; failures are reported and observable.
- Jobs re-check state on execution (the world changed since dispatch).

## Checklist

- [ ] One transaction per unit of work; no external calls inside it.
- [ ] Every side effect leaving the process is after commit (or via outbox).
- [ ] Retried paths have an idempotency mechanism from the table above.
- [ ] Concurrency-sensitive writes use locks, atomic updates, or unique indexes.
- [ ] Events are past-tense facts, dispatched after commit, with idempotent listeners.
