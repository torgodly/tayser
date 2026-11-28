# History, lifecycle, and deletion

Contents: [Capture columns](#capture-columns) · [Status history](#status-history) ·
[Snapshots](#snapshots) · [Effective-dated values](#effective-dated-values) ·
[Audit trail](#audit-trail) · [Soft delete vs archive](#soft-delete-vs-archive) ·
[Retention](#retention)

Step 3 of the procedure in [SKILL.md](../SKILL.md): rich data means the database can answer
"who did this, when, why, and what did it look like then?" without guessing from logs.

## Capture columns

| Column | On | Rule |
|---|---|---|
| `created_at`, `updated_at` | every table | UTC, set by the framework or the database |
| `{event}_at` + `{event}_by_id` | entities with human lifecycle events | One pair per milestone people ask about: `approved_at` + `approved_by_id` |
| `{event}_reason` | decisions (reject, cancel, refund, override, manual adjustment) | Free text with a length limit, or a reason code (reference list) plus optional note |
| `source` | records created through several channels | Enum: `web`, `api`, `import`, `admin`, `system` |
| `provider`, `provider_reference` | records mirrored from an external system | Unique together; store the provider's IDs, never only yours |
| `import_batch_id` | rows created by bulk imports | FK to an `imports` table holding file, actor, counts, errors |
| `idempotency_key` | operations a client may retry | Unique per actor and operation |

Personal data in capture columns (IP address, user agent, device) follows its data class and
retention; store it in the audit trail, not on every business row.

## Status history

```
order_status_changes
  id                bigint identity
  order_id          FK → orders, cascade (the history belongs to the order)
  from_status       string, NULL for the first state
  to_status         string, NOT NULL
  changed_by_id     FK → users, restrict; NULL only for system changes
  source            string (web, api, admin, system, provider)
  reason            string, nullable
  context           json, nullable (provider event ID, rule that fired)
  created_at        instant, microsecond precision
  index (order_id, created_at)
```

- Written by the action that changes the status, in the same transaction, after the guard check.
- Append-only: never updated or deleted by application code (only the retention job may remove
  it, with the parent).
- Order by `id` or a microsecond timestamp; second precision cannot order two changes in the same
  second.
- The current `status` stays on the entity for fast filtering. The history is the trail, not the
  source for lists.
- One history table per entity with a real lifecycle beats one generic table: real foreign
  keys, simple indexes, typed statuses.

## Snapshots

A transactional record keeps the values that were true when it happened:

- An order line stores `product_id` **and** `product_name`, `unit_price_minor`, `currency`,
  `tax_rate_percent`, `discount_minor` at order time.
- An invoice stores the billing name, address, and tax number as issued.
- A payment stores the amount, currency, and exchange rate used.

Never recompute a past document from today's catalog. If the live entity changes, past records
must not.

## Effective-dated values

For values that change over time and are looked up "as of" a date (prices, tax rates, exchange
rates, commission plans, salaries, assignments):

- One row per version with `valid_from` (NOT NULL) and `valid_to` (NULL = current), as a
  half-open range `[valid_from, valid_to)`.
- No overlapping versions for the same key. PostgreSQL: an exclusion constraint on a range, or
  18+'s temporal `PRIMARY KEY … WITHOUT OVERLAPS`. Elsewhere: close the current row and insert the
  next one in one transaction, under a lock on the parent.
- "As of" query: `valid_from <= :t AND (valid_to IS NULL OR valid_to > :t)`, indexed on
  `(key, valid_from)`.
- Transactions reference or snapshot the version they used.
- MariaDB offers system-versioned tables (`WITH SYSTEM VERSIONING`) for full row history;
  PostgreSQL and MySQL have no native equivalent, so use history tables or an audit package.

## Audit trail

The audit trail proves who did what to money, data, and permissions; events and retention rules
are in [logging and alerting](../../secure-coding/references/logging-and-alerting.md) and
[financial integrity](../../secure-coding/references/financial-integrity.md#audit-trail-and-reconciliation).
Schema rules:

- A dedicated append-only table (or write-once store), never the application log.
- Each entry: actor (and impersonator), operation, subject type and ID, before and after values of
  the changed fields, reason, source, correlation ID, UTC time with microseconds.
- Record **business events from actions** ("limit raised from X to Y because Z") as well as
  model diffs; diffs alone lose the why.
- Chosen through `package-first` (audit or activity log row of the stack catalog) rather than
  hand-rolled.
- Grows fast: plan retention and the large-table rules from day one.

## Soft delete vs archive

| Need | Use | Why |
|---|---|---|
| Hide a record from normal views but keep it as part of the business ("closed account", "discontinued product") | **Archive state**: `archived_at` + `archived_by_id`, or a lifecycle status | Explicit in queries, keeps foreign keys valid, reportable |
| Undo an accidental delete for a limited time | **Soft delete** (`deleted_at`) plus a scheduled purge after N days | A trash bin is a product feature with a window |
| Remove the row from the live system but keep it for compliance | **Hard delete** after copying the row to an archive table or a `deleted_records` table (JSON of the row, table name, actor, time) | Live tables stay clean; recovery is still possible |
| Ledger entries, audit entries, issued invoices | **Never deleted**; corrections are reversing entries | Append-only by rule |
| Personal data at the end of its retention | Hard delete or irreversible anonymization | Soft delete is not deletion |

Soft delete is the exception because every query, unique constraint, index, foreign key, and
report must remember it. When you use it:

- Unique columns need a partial unique index or the generated-column trick
  ([unique constraints](keys-constraints-indexes.md#unique-constraints)).
- Hot queries need indexes that serve "not deleted": include `deleted_at` in the composite, or a
  partial index `WHERE deleted_at IS NULL`.
- Delete rules do not fire: the action soft-deletes or detaches children itself.
- Historic records that point at a soft-deleted parent (an order's customer) must still load it.
- Restoring checks the same invariants as creating (the slug may be taken now).
- A purge job hard-deletes rows older than the window, with a test.

## Retention

- Every table with personal or high-volume data has a retention period, recorded as a decision
  and implemented as a scheduled, tested pruning job
  ([data protection](../../secure-coding/references/data-protection.md#retention-and-deletion)).
- Financial records outlive account closure: keep the rows, anonymize or detach the personal
  data where the law allows.
- Prune in bounded batches by primary key, or drop time partitions
  ([large tables](large-tables.md#retention-and-archival)).
