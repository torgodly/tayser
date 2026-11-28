# Financial correctness and abuse controls

Contents: [Representing money](#representing-money) · [Validating a money request](#validating-a-money-request) ·
[Double spend and races](#double-spend-and-races) · [Ledger and state](#ledger-and-state) ·
[Payment providers and webhooks](#payment-providers-and-webhooks) · [Limits and velocity](#limits-and-velocity) ·
[Audit trail and reconciliation](#audit-trail-and-reconciliation) · [Business-logic abuse](#business-logic-abuse) ·
[Checklist](#checklist)

**Canonical owner of the money domain rules** (representation, validation, ledger, limits,
provider webhooks, audit, reconciliation). Other skills link here instead of restating them.
Mechanics (transactions, idempotency keys, locks, outbox) live in
[backend-architecture's transactions reference](../../backend-architecture/references/transactions-events-idempotency.md).
Wallet, ledger, and money-math packages are chosen through [package-first](../../package-first/SKILL.md).

## Representing money

| Rule | Detail |
|---|---|
| Never floating point | Not in the database, the backend, the JSON payload, or client arithmetic. JS `number` is a float: send amounts as integer minor units (or decimal strings), and do arithmetic on the server |
| Integer minor units **per currency** | The exponent comes from ISO 4217: most currencies use 2; LYD, KWD, BHD, OMR, JOD, TND, IQD use 3; JPY uses 0. Never hard-code "× 100" |
| Or an exact decimal type | A database `DECIMAL(p, s)` with a fixed scale and an arbitrary-precision library in code |
| Amount + currency together | Every amount column has a currency column (or a fixed, documented currency). Arithmetic across currencies throws |
| Exchange rates | Decimal with enough scale (e.g. 8–10 places). Store the rate, its source, and its timestamp with each conversion. Quotes expire |
| Rounding | One explicit rounding mode per business rule (e.g. half-up for fees, half-even for interest), applied once, at a documented step. Never implicit |
| Splitting | Use an allocation algorithm so parts sum exactly to the total (installments, fee splits); never divide and round each part independently |
| Display | Format with locale-aware APIs (`Intl.NumberFormat`, the framework's currency formatter); formatting never feeds back into arithmetic |

## Validating a money request

Check all of these on the server, inside the action, for every value-moving operation:

- Amount is an integer in minor units, `> 0`, with no hidden fraction, and `≤` the
  per-transaction limit.
- Currency equals the source account's currency (or an explicit, quoted conversion exists).
- Source account belongs to the actor (or the actor is authorized on it), is active, and is
  not frozen, closed, or under review. The destination exists and can receive.
- Source and destination differ when self-transfer makes no sense.
- KYC tier and product limits allow the amount (see Limits).
- Fees, prices, discounts, and totals are **computed on the server** from stored data. Any
  such value sent by the client is ignored or compared and rejected on mismatch.
- Refunds and reversals: `amount ≤ captured − already refunded`, back to the original
  payment method or account only.

## Double spend and races

| Threat | Control |
|---|---|
| Two concurrent debits both pass the balance check | Check and debit in one transaction with a row lock, or an atomic conditional update (`… SET balance = balance - :a WHERE id = :id AND balance >= :a`) and assert one affected row |
| Transfers between two accounts deadlock | Lock both accounts in a fixed order (e.g. ascending ID); bounded retry of the whole transaction |
| Double-click, mobile retry, or replayed request | Client-supplied idempotency key, scoped to actor + operation, stored with the result; same key + different payload → 422; same key while the first is still running → 409 |
| Queue retry repeats a payout | Idempotency by business key (unique constraint on `payout_id`), state check inside the lock |
| Limit check races (two transfers each under the daily limit, together over it) | Compute and enforce the limit inside the same lock/transaction as the debit |
| Negative balance through any path | Database check constraint (`balance >= 0`) where the business forbids overdraft, as a last line of defense |
| Partial failure mid-transfer (debit without credit) | One transaction for all ledger entries; failure rolls back everything (A10) |

## Ledger and state

- **Double-entry:** every movement writes balanced entries (debits = credits) in one
  transaction. Per currency, the sum of all entries is zero. A cached balance, if any, is
  updated in the same transaction and reconciled against the entries.
- **Append-only:** ledger entries and audit records are never updated or deleted. Enforce it
  with database permissions or triggers, not just code. A correction is a reversing entry
  that references the original.
- Each entry references its business operation (transfer, refund), the actor, the
  idempotency key, and a created-at timestamp in UTC.
- **State machine:** each payment or transfer has explicit states (e.g. `pending →
  authorized → captured → partially_refunded → refunded`, plus `failed`, `reversed`).
  Allowed transitions are defined in one place and checked inside the lock. Terminal states
  are final.

## Payment providers and webhooks

- Mark an order paid only on a **server-side** confirmation: a verified webhook or a server
  call to the provider. Never on the browser's return URL.
- Webhooks: verify the signature (constant-time compare) on the raw body, reject timestamps
  outside a tolerance window (e.g. 5 minutes), store the provider event ID, and skip
  duplicates. Then re-check that amount, currency, and merchant reference match your record.
- Process webhooks asynchronously and in any order: re-load state and apply only valid transitions.
- A provider timeout means "unknown", not "failed". Do not blindly retry a non-idempotent
  charge. Query the provider or wait for reconciliation, and use the provider's idempotency
  keys on outbound calls.
- Use restricted provider keys, separate per environment, and sandbox keys outside production.

## Limits and velocity

Define limits as configuration or data per product and KYC tier, never as scattered constants.

| Limit | Examples |
|---|---|
| Amount | Per transaction, per day, per month, per account and per KYC tier |
| Count | Transfers per hour, refunds per day, failed payments per card |
| New-payee risk | Lower limit or cooling-off period for a new payee or new device; step-up on first transfer |
| Endpoint rate | Login, OTP send/verify, account or phone lookups, transfer creation, exports |
| Admin | Manual adjustments above a threshold require maker-checker (`authorization.md`) |

- Define the "day" for daily limits in a fixed business time zone. Store timestamps in UTC.
- Exceeding a velocity rule holds the transaction for review, or rejects it with a clear,
  translatable reason. Never fail silently.
- Notify the user of every money movement and every limit or payee change.

## Audit trail and reconciliation

- **Audit log** (separate from application logs): who (actor + impersonator), what
  (operation, target IDs, before/after), when (UTC), where (IP, device, channel), why
  (reason or ticket for staff actions), result, correlation ID. Append-only, retained for the
  regulatory period. High-assurance option: hash-chain entries or write-once storage.
- **Reconciliation jobs** (at least daily): ledger vs provider settlement reports vs bank
  statements; cached balances vs entry sums; the zero-sum invariant per currency.
  A mismatch raises an alert and opens an investigation record. Never auto-"fix" balances.

## Business-logic abuse

| Abuse | Control |
|---|---|
| Promotion farming (multi-accounting, self-referral, coupon reuse) | One per verified user/device; server-side caps; issuance idempotent; payout delayed until the qualifying action settles |
| Rounding exploitation via many micro-transactions | Minimum amounts; fees rounded by a fixed policy; velocity limits |
| Currency or rate arbitrage | Quoted rates with expiry and a locked rate per quote |
| Time-of-check/time-of-use (status changes between check and act) | Re-check state inside the lock right before the write |
| Account enumeration through payee lookup | Rate limit, require authentication, return minimal masked data |
| Refund to a different instrument | Refunds only to the original source |

## Checklist

- [ ] Integer minor units per currency exponent, never floats; the server computes and validates every amount
- [ ] Check-and-debit atomic; locks in fixed order; idempotency key on every money request
- [ ] Ledger double-entry, append-only, corrections by reversal; explicit state machine
- [ ] Paid only on verified server-side confirmation; webhooks signed, deduplicated, re-checked
- [ ] Limits enforced inside the transaction; every movement audited; reconciliation job and alert
