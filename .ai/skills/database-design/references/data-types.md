# Data types: money, time, enums, JSON, text

Contents: [Type map](#type-map) · [Money and currency](#money-and-currency) · [Time](#time) ·
[Enums and codes](#enums-and-codes) · [JSON columns](#json-columns) ·
[Text and collation](#text-and-collation) · [Files](#files)

Step 4 of the procedure in [SKILL.md](../SKILL.md). The pack maps each row to its schema-builder
method and ORM cast.

## Type map

| Concept | Type | Notes |
|---|---|---|
| Primary and foreign keys | 64-bit integer | Same type on both ends |
| Public identifier | ULID (26 chars) or UUID (native `uuid` on PostgreSQL) | Unique index |
| Short code (currency, country, language) | fixed `CHAR(n)` or short `VARCHAR` | ISO 4217, ISO 3166-1 alpha-2, BCP 47 |
| Name, title, short text | `VARCHAR` sized to the domain | Limit matches validation |
| Long text | `TEXT` | Never in a B-tree index |
| Email | `VARCHAR(254)`, lowercased on write | Unique per tenant |
| Phone | `VARCHAR(16)` in E.164 (`+218912345678`) | Normalize on write |
| URL | `VARCHAR(2048)` or `TEXT` | Validate scheme |
| Boolean flag | `BOOLEAN` NOT NULL with default | An event with a time is a timestamp instead |
| Count, quantity | integer; `BIGINT` when it can pass 2 billion | Check `>= 0` |
| Money | `BIGINT` minor units + `CHAR(3)` currency | See below |
| Rate, percentage | `DECIMAL(p, s)` with a fixed scale, or integer basis points | Name carries the unit |
| Measured value | integer in the smallest unit you need, or `DECIMAL` | `weight_grams`, `distance_meters` |
| Instant | UTC, time-zone-aware type | See [Time](#time) |
| Calendar date | `DATE` | Birthdays, due dates, business dates |
| Duration | integer with a unit suffix | `duration_seconds` |
| Status, kind | short `VARCHAR` + application enum | See [Enums](#enums-and-codes) |
| Open attribute bag, external payload | JSON (`jsonb` on PostgreSQL) | See [JSON](#json-columns) |
| IP address | PostgreSQL `inet`; `VARCHAR(45)` elsewhere | Personal data |
| File | storage path + metadata columns | See [Files](#files) |
| Encrypted field | `TEXT` (ciphertext is longer than the value) | Plus a blind-index column for exact lookups ([data protection](../../secure-coding/references/data-protection.md#encrypt)) |

Never `FLOAT`/`DOUBLE` for money or anything that must add up exactly, and never PostgreSQL's
`money` type (locale-dependent, single currency).

## Money and currency

Domain rules (minor units per ISO 4217 exponent, rounding, allocation, ledgers, limits) are owned
by [financial integrity](../../secure-coding/references/financial-integrity.md#representing-money).
Column rules:

- `{name}_minor` as `BIGINT` plus a `currency` column (`CHAR(3)`). A table with several amounts
  in one currency shares one `currency`; amounts in different currencies each get
  `{name}_currency`.
- The minor-unit exponent comes from the currency (2 for most, 3 for LYD, KWD, BHD, OMR, JOD,
  TND, IQD, 0 for JPY), in code, never in the column name: `cents` is wrong for half the world.
- Signed for ledger entries (debits and credits), non-negative with a check for prices,
  totals, and balances that cannot go below zero.
- `DECIMAL` only for values that need sub-minor precision (unit rates such as price per litre,
  interest accruals), with a fixed scale and a documented rounding step.
- Exchange rates: `DECIMAL(20, 10)` with the rate's source and timestamp stored with each
  conversion.
- Store each component that made a total (subtotal, discount, tax per line, fees) as well as
  the total. Never re-derive an issued amount from today's rules.

## Time

- The application, database connection, and server run in UTC. Convert to the reader's time zone
  only for display.
- Instants use a time-zone-aware type:

| Engine | Instant type | Why |
|---|---|---|
| PostgreSQL | `timestamptz` | Stores UTC; `timestamp without time zone` loses the meaning of the value |
| MySQL 8 / MariaDB | `DATETIME` for business instants | `TIMESTAMP` ends on 2038-01-19 and converts through the session time zone; with UTC everywhere, `DATETIME` is safe and unbounded. `TIMESTAMP` is tolerable only for system `created_at`/`updated_at`; choose once per project and record it |
| SQLite (local, tests) | text, written by the framework | No native type |

- Precision: seconds for ordinary columns; microseconds (`(6)`) for history, audit, and event
  tables where order within a second matters.
- A calendar fact is a `DATE`, never midnight in some time zone ("born on", "due on",
  "business day").
- A future local event (an appointment at 09:00 in a city) stores the local date and time
  **plus** the IANA time-zone name (`Africa/Tripoli`), because time-zone rules change before the
  event happens. Compute the instant when needed.
- Users and tenants that see dates have a `timezone` column (IANA name) and usually a `locale`.
- Day, week, and month boundaries for reports are computed in the tenant's time zone, then
  queried as UTC ranges `[start, end)`.

## Enums and codes

- Store a **short string** (`VARCHAR(32)`) with stable lowercase snake_case values, backed by an
  application enum and validated against it at the edge.
- Not a native database enum: MySQL `ENUM` needs an `ALTER TABLE` per change and sorts by
  position; PostgreSQL enum types cannot drop values; frameworks map "enum" columns differently
  per engine.
- Not integer codes: `3` means nothing in a query, a report, or an export.
- For a critical status, add a named check constraint listing the allowed values, replaced by a
  migration when the enum gains a case
  ([check constraints](keys-constraints-indexes.md#check-constraints)).
- Values are stored data: renaming one is a data migration (expand → migrate → contract), never
  an in-place edit of the enum. Removing one requires that no row uses it.
- When items carry attributes or are edited at runtime, use a reference table with a foreign
  key instead ([modeling](modeling.md#entity-snapshot-reference-or-enum)).

## JSON columns

| Use JSON for | Don't use JSON for |
|---|---|
| Raw payloads from providers and webhooks, kept for audit and replay | Anything you filter, sort, join, or aggregate in normal queries |
| Open attribute bags whose keys vary per row (product specs per category) | References to other rows (no foreign keys inside JSON) |
| User or tenant settings read as one unit | Values with their own lifecycle or history |
| Snapshot of a document as issued | Lists of related records (use a table) |

- PostgreSQL: `jsonb` (indexable, deduplicated keys). MySQL: `JSON`.
- Filtered paths get an index: an indexed generated column or expression index on the path
  (all engines), GIN for containment (PostgreSQL), multi-valued index for arrays (MySQL).
- Validate the shape in the application before writing; include a `version` key in long-lived
  payloads whose shape can change.
- Keep documents small (a few KB): large JSON on a hot table bloats every row read. Move big
  payloads to a side table or storage.
- Personal data inside JSON is still personal data: classify, mask, and expire it.

## Text and collation

- Size limits to the domain and mirror them in validation; the default 255 is fine for names,
  wrong for codes (`CHAR(3)`) and long content (`TEXT`).
- MySQL: `utf8mb4` with a Unicode collation; never `utf8mb3`. Collations ending in `_ci` are
  case- and accent-insensitive in comparisons and unique indexes; PostgreSQL and SQLite compare
  exactly. Normalize on write, so behaviour does not depend on the engine.
- Search over languages with letter variants (Arabic alef and hamza forms, ta marbuta, diacritics)
  uses a normalized search column or the full-text engine's normalization, not raw `LIKE`.
- Store user input as entered (trimmed); escape on output, never on input.

## Files

- Files live in object storage or the framework's storage disk, never as database BLOBs.
- The row stores disk, path, original name, MIME type, size in bytes, checksum, uploader, and
  timestamps; one row per file, related to its owner by a foreign key (or polymorphic link for
  shared media).
- Private files are served through authorized, expiring URLs (`secure-coding` uploads rules).
