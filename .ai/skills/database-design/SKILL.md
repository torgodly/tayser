---
name: database-design
description: "Use when a schema needs a modeling decision: entities, naming, keys and public IDs, constraints, indexes, history, money, time, enums, JSON, tenancy, polymorphism, large tables, migration safety. Laravel entry: laravel-database. Not for ORM syntax."
---

# Database Design

Rules that must always hold live in the database (types, NOT NULL, foreign keys, unique and
check constraints), not only in validation. Capture rich business facts on purpose: who did
what, when, why, and the values at the time. With a stack pack, the pack skill is the entry
point (Laravel: `laravel-database`). Packs may add `references/stack-*.md` here.

## Procedure

1. **Start from use cases and queries:** the actions that write the data and every screen,
   filter, sort, export, and job that reads it. Infrastructure entities (wallets, media, roles,
   audit, tags, settings) may be package-owned ([below](#package-owned-tables)).
2. **Model the entities** ([modeling](references/modeling.md)): entity, snapshot, reference
   list, or enum; owner; cardinality. Every real association is a foreign key.
3. **Model the lifecycle:** states, transitions, and *who*, *when*, *why* per event
   ([history and lifecycle](references/history-and-lifecycle.md)).
4. **Name and type every column** (table below, [data types](references/data-types.md)).
5. **Keys, constraints, indexes** from step 1's queries
   ([keys, constraints, indexes](references/keys-constraints-indexes.md)).
6. **Rollout:** a populated table changes through expand → migrate → contract
   ([migration safety](references/migration-safety.md)); past ~10M rows read
   [large tables](references/large-tables.md). Ask before anything destructive (drop, rename,
   narrowing a type, deleting data). Update the feature doc's *Data* section.

Asked only to design or review? Stop after step 5 and deliver the *Data* section draft (tables,
columns, keys, foreign keys with delete rules, each index with its query, open decisions with
a recommendation). No migration until the owner approves.

## Package-owned tables

Tables a package publishes keep the package's schema, even where it breaks these conventions.
Never retype or edit them or their migrations, and never build a parallel table. Reference
them with a foreign key of the same type; extend through the package's metadata column, a
custom model in its config, or your own 1:1 table. Your own tables follow the kit conventions.

## Defaults

- Every entity table has a 64-bit integer `id`, `created_at`, `updated_at` (UTC). Records that
  leave the system (URL, API, export, email link) also get a unique, time-ordered `public_id`
  (ULID). Never expose the integer `id`.
- Every reference is a foreign key with an explicit delete rule: **restrict** by default,
  **cascade** only for composition (order lines, link rows), **set null** only for an optional
  reference that may disappear.
- NOT NULL unless "unknown" is a real state; NULL never means empty, false, or zero.
- Every natural key (email, slug, SKU, provider reference, idempotency key) is unique, scoped
  by tenant where tenant-owned; the tenant column leads those indexes
  ([tenant isolation](../secure-coding/references/authorization.md#tenant-isolation)).
- Status is a short string backed by an application enum, never a native database enum.
- Money is integer minor units plus an ISO 4217 currency; instants UTC; calendar dates `DATE`.
- No soft deletes by default: "hide but keep" is a domain state (`archived_at`).
- PostgreSQL is recommended; CI runs migrations on the production engine. Reference data comes
  from an idempotent seeder, not migrations.

## Naming conventions

| Object | Convention | Example | Avoid |
|---|---|---|---|
| Table | snake_case plural noun | `orders`, `order_lines` | `tbl_order`, `OrderLine` |
| Pure link table (no own data) | both singular names, alphabetical | `product_tag`, `role_user` | `products_tags` |
| Link with its own facts | a real plural noun, own `id` | `memberships`, `enrollments` | `team_user` with six extra columns |
| Column | snake_case, singular, no table prefix | `name`, `email` | `order_name`, `strName` |
| Primary key | `id` | `id` | `order_id` on `orders` |
| Foreign key | `{referenced_singular}_id` or `{role}_id` | `customer_id`, `author_id` → `users` | `customer`, `cust_id` |
| Public identifier | `public_id` | `public_id` (ULID) | exposing `id` |
| Actor | `{past_participle}_by_id` | `approved_by_id`, `cancelled_by_id` | `approver`, `approved_by` |
| Instant | `{past_participle}_at` | `published_at`, `cancelled_at` | `publish_date`, `is_published` |
| Calendar date | `{noun}_date` | `birth_date`, `due_date` | a midnight timestamp |
| Boolean flag | `is_` / `has_` / `can_` + positive word | `is_default`, `has_parking` | `not_active`, `flag` |
| Status, kind | the concept; values lowercase snake_case | `status` = `partially_refunded`, `payment_status` | labels, `1`/`2` |
| Money | `{name}_minor` + `currency` | `total_minor`, `currency` | `total` float, `price_cents` |
| Quantity with a unit | unit suffix | `weight_grams`, `duration_seconds` | `weight` |
| Rate, percentage | `_percent` (decimal) or `_bps` (integer) | `tax_rate_percent`, `fee_bps` | `tax` |
| Counter cache | `{plural}_count` | `comments_count` | `num_comments` |
| JSON | what it holds | `settings`, `provider_payload` | `data`, `info`, `extra` |
| Index, constraint | `{table}_{columns}_{index\|unique\|foreign\|check}` | `orders_customer_id_placed_at_index` | unnamed raw constraints |

Identifiers are English whatever the UI language, unabbreviated except universal terms (`url`,
`ip`, `sku`, `iso`), not reserved words (`order`, `group`, `key`: use `position`, `sort_order`),
and at most 63 characters (PostgreSQL's limit). Name long composite indexes explicitly.

## Index this, don't index that

| Index | Don't index |
|---|---|
| Every foreign key column, as the leading column of some index (MySQL adds one itself; PostgreSQL and SQLite never do) | A prefix of an existing composite: `(a)` when `(a, b)` exists |
| Unique natural keys (the unique index is the constraint) | A column no real query filters, sorts, or joins on |
| A filter plus sort used by a list: equality columns first, then the range or sort column, e.g. `(tenant_id, status, created_at)` | A low-selectivity column alone (boolean, three-value status); use a partial index for the rare value, or a composite |
| Keyset pagination columns plus `id` as tiebreaker | Tables that stay small (lookup lists under ~1k rows) |
| A hot subset: partial index (`WHERE deleted_at IS NULL`, `WHERE status = 'pending'`) | Frequently updated columns nobody queries (`last_seen_at`) |
| Normalized lookups: expression index (`lower(email)`) | Long text or JSON with a B-tree; use full-text, GIN, or an indexed generated column |

Confirm new indexes with the query plan on realistic data. Engine differences and composite
order: [keys-constraints-indexes.md](references/keys-constraints-indexes.md#index-design).

## Data-quality rules

1. **Actor and reason:** each human event stores `{event}_by_id` next to `{event}_at`, plus a
   reason where a person decides; system events record their `source`.
2. **Timestamps over booleans** for events: `verified_at`, not `is_verified`.
3. **Status history:** append-only (from, to, actor, reason, time), written in the same
   transaction as the change.
4. **Never overwrite what the past depends on:** snapshot it (an order line copies name, price,
   tax rate) or effective-date it; corrections append.
5. **Normalize on write** (trim, lowercase emails, E.164 phones). Personal columns are
   classified and get a retention period ([data protection](../secure-coding/references/data-protection.md)).

## Checklist

- [ ] Every query has a supporting index, and every index has a query.
- [ ] Foreign keys everywhere with explicit delete rules; NOT NULL, unique, and check constraints carry the invariants.
- [ ] Actor, timestamps, status history, and snapshots capture who, when, why, and the values at the time.
- [ ] Owned tables follow the names and types; package-owned tables keep the package's schema.
- [ ] Populated tables change through expand → migrate → contract; destructive steps approved; the *Data* section updated.
