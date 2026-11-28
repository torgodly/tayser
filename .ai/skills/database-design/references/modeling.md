# Modeling: from use cases to tables

Contents: [Inputs](#inputs-the-query-list) · [Kinds of data](#entity-snapshot-reference-or-enum) ·
[Ownership](#ownership) · [Cardinality](#cardinality) · [Lifecycle and state](#lifecycle-and-state) ·
[Who, when, why](#who-when-why) · [Generous relationships](#generous-relationships) ·
[Polymorphism](#polymorphism-trade-offs) · [Tenancy columns](#tenancy-columns) ·
[Anti-patterns](#anti-patterns)

Step 2 and 3 of the procedure in [SKILL.md](../SKILL.md). The output is a list of tables, each
with its owner, relationships, lifecycle, and the queries it serves.

## Inputs: the query list

Write this table before any column. It drives keys, indexes, and what history to keep.

| Reader or writer | Operation | Filters | Sort | Rows touched | Frequency |
|---|---|---|---|---|---|
| Orders list (staff) | read | tenant, status, date range | `placed_at` desc | 25 per page of ~2M | every page view |
| `CancelOrder` action | write | id | n/a | 1 order + 1 history row | ~50/day |
| Monthly revenue export | read | tenant, month | n/a | ~40k | monthly job |

A screen nobody listed gets no index. A filter in the UI is a query and goes in the list.

## Entity, snapshot, reference, or enum

| Kind | Test | Shape |
|---|---|---|
| Entity | Has identity and a lifecycle; other rows point at it | Own table, `id`, timestamps, owner FK |
| Value | Defined by its attributes, no identity (address, period, money) | Columns on the owner (`billing_city`, `starts_at` + `ends_at`); a 1:1 table if it is large, optional, or sensitive |
| Snapshot | A copy frozen at an event (price, name, tax rate at order time) | Columns on the transactional row, **plus** the FK to the live entity |
| Reference list | A managed list whose items carry attributes or are edited at runtime (countries, categories, units, reasons) | Lookup table + FK; seeded idempotently |
| Enum | A fixed set of codes with no attributes; adding one needs a code change anyway | Short string column + application enum ([data types](data-types.md#enums-and-codes)) |

When unsure between reference list and enum: if an admin will ever add, rename, reorder, or
deactivate an item, it is a reference list.

## Ownership

- Every row has exactly one owner path up to the tenant or the owning user: `order_lines →
  orders → customers → tenant`. Draw it. A table with no owner path is a design smell.
- Delete rules follow ownership. Cascade only along composition edges (the child means nothing
  without the parent). Everything else restricts, and the application decides what deleting a
  parent means (archive it, reassign the children, refuse).
- Users and other actors are deactivated or anonymized, not hard-deleted, so the foreign keys
  that record their actions can restrict. Account closure follows the
  [retention rules](../../secure-coding/references/data-protection.md#retention-and-deletion).

## Cardinality

| Relationship | Shape | Notes |
|---|---|---|
| One-to-many | FK on the many side; NOT NULL when the child cannot exist alone | The default relationship |
| One-to-one | FK on the dependent side with a unique constraint | Split only for an optional group, large or rarely read columns, sensitive or encrypted data, or a different lifecycle |
| Many-to-many, no facts | Link table, composite primary key `(a_id, b_id)`, plus an index led by `b_id` | Both FKs cascade; queried from both directions |
| Many-to-many with facts | Promote to an entity with a real name (`memberships`): own `id`, the facts (role, quantity, `joined_at`, `added_by_id`), timestamps, unique `(a_id, b_id)` if one link per pair | Most "pivots" grow facts; name them early |
| Optional reference | Nullable FK, delete rule set null or restrict | Nullable only if "none" is a real state |
| Hierarchy | `parent_id` self-reference (adjacency list), recursive CTE to read subtrees | Materialized path or closure table only when whole-subtree reads are hot and measured |
| Ordered children | `position` integer, unique `(parent_id, position)` | Re-number in one transaction |

## Lifecycle and state

1. List the states, the allowed transitions, and the terminal states. Write them where the
   code enforces them (one place) and in the feature doc.
2. One `status` column per **independent** lifecycle: an order's `status`, `payment_status`,
   and `fulfillment_status` change for different reasons, so they are separate columns, never
   one combined value (`paid_and_shipped`).
3. Add milestone columns for the transitions people ask about: `placed_at`, `paid_at`,
   `cancelled_at` + `cancelled_by_id` + `cancellation_reason`.
4. Keep the full trail in a status history table ([history and lifecycle](history-and-lifecycle.md#status-history)).
5. Guarded transitions with side effects across four or more states may justify a state
   machine package (chosen through `package-first`). Money state machines follow
   [financial integrity](../../secure-coding/references/financial-integrity.md#ledger-and-state).

## Who, when, why

| Event | Capture |
|---|---|
| A person creates a business record | `created_by_id` when "who created it" matters to the business, plus `source` |
| A person moves a record through its lifecycle | `{event}_at`, `{event}_by_id`, and a reason for decisions (reject, cancel, refund, override) |
| A system or integration changes a record | `source`, the external reference (`provider`, `provider_reference`), the job or import batch ID |
| An important field is edited (price, limit, permission, bank details) | Audit entry with before and after ([audit](history-and-lifecycle.md#audit-trail)) |
| A value moves money | Ledger entries with actor, operation, idempotency key ([financial integrity](../../secure-coding/references/financial-integrity.md)) |

Skip `updated_by_id`: it records only the last editor and hides everything before. Use
milestone columns, history, or audit instead.

## Generous relationships

The owner's standing request: data is designed so it can be reached through relationships.

- Every real-world association is a foreign key, not a copied string (`city_id`, not a
  `city` text column, when cities are a managed list). Snapshots keep the FK *and* the copy.
- Every row is reachable from its owner through relationships, and every foreign key is defined
  in the ORM from both sides (stack depth: the pack's relationships reference).
- Link tables carry the facts of the link (who added it, when, in what role). Give them
  timestamps.
- Denormalize the tenant column onto child tables, so scoping and indexes never need a join.
- Derived values (totals, counters, balances) are stored only with a rule for keeping them
  correct: updated in the same transaction, or rebuilt by a job and reconciled.

## Polymorphism trade-offs

A polymorphic link (`commentable_type` + `commentable_id`) cannot have a foreign key, so the
database cannot stop orphans or wrong types.

| Option | Integrity | Use when |
|---|---|---|
| Polymorphic columns (type + id) | None from the database; the application cleans up on parent delete | The child is generic and attaches to many parent types: comments, attachments, tags, activity, notifications |
| Exclusive arc: one nullable FK per parent type + a check "exactly one is set" | Full FKs | Two or three parent types that need referential integrity |
| One table per parent (`order_notes`, `ticket_notes`) | Full FKs | The children differ by parent or are queried separately |
| Supertype table (`parties` with `people` and `organizations`) | Full FKs to the supertype | Several entities share an identity and are referenced the same way (payer, owner, counterparty) |

With polymorphic columns: store a stable alias in the type column (never a class name), and treat
aliases as schema values: renaming one is a data migration. Index `(type, id)`, delete children
when the parent is deleted (in the action), and give exclusive arcs a check constraint
(`num_nonnulls(a_id, b_id) = 1` on PostgreSQL, a boolean sum elsewhere).

## Tenancy columns

Choose the tenancy model once (shared tables with a tenant column is the default) and record
it; isolation controls live in [authorization](../../secure-coding/references/authorization.md#tenant-isolation).
Column rules for the shared-table model:

- The tenant column is named for the domain (`team_id`, `organization_id`, `merchant_id`), NOT
  NULL, a restricting foreign key, and present on **every** tenant-owned table, children
  included.
- It leads every composite index and every unique constraint: `unique(team_id, email)`,
  `index(team_id, status, created_at)`.
- High assurance: make cross-tenant references impossible with composite foreign keys. The
  parent gets unique `(team_id, id)`, the child references `(team_id, order_id)`.
- Global data (countries, currencies, plans) has no tenant column. Tenant-customizable lists get
  a nullable tenant column only if global and tenant rows truly share one table; otherwise use two
  tables.

## Anti-patterns

| Anti-pattern | Instead |
|---|---|
| Entity-attribute-value tables (`attributes(entity_id, key, value)`) | Real columns; JSON for genuinely open attribute bags |
| Comma-separated IDs or tags in one column | A link table |
| JSON holding data you filter, join, sum, or reference | Columns and tables ([JSON](data-types.md#json-columns)) |
| One `type` column that changes what the other columns mean | Separate tables, or a supertype with subtype tables |
| The same fact twice (`city` text and `city_id`) with no snapshot reason | One source of truth |
| A god table that every feature adds columns to | Split by lifecycle and owner (1:1 side tables) |
| Deleting or overwriting rows that reports, ledgers, or disputes need | Archive state, history, snapshots ([history and lifecycle](history-and-lifecycle.md)) |
