# Migration safety

Contents: [Principles](#principles) · [Expand, migrate, contract](#expand-migrate-contract) ·
[Operation safety](#operation-safety) · [Backfills](#backfills) · [Locks and timeouts](#locks-and-timeouts) ·
[Renames](#renames) · [Destructive changes](#destructive-changes) · [Rollback and history](#rollback-and-history) ·
[Testing migrations](#testing-migrations)

**Canonical home of expand → migrate → contract.** Other skills link here. Step 7 of the
procedure in [SKILL.md](../SKILL.md). Stack commands are in the pack (Laravel: the
migrations reference of `laravel-database`).

## Principles

- **Old code and new schema coexist.** During a deploy the previous release keeps serving
  traffic while migrations run, and rollouts across servers overlap. Every migration must work
  with the code version before it.
- Migrations run before the new code serves traffic. Contract steps ship only after no running
  code reads the old shape.
- One migration, one concern. Schema changes and large data changes are separate steps.
- Migrations are history: they never import application models, enums, or config that can change
  later; they use literal table names and values.
- A migration that ran in any shared environment, or is merged to the main branch, is never
  edited. Fix forward with a new one.

## Expand, migrate, contract

| Step | Ships in | Does |
|---|---|---|
| **Expand** | release N | Add the new table, column (nullable or with a constant default), or index. The code writes the new shape, and the old one too while both exist. No renames, no drops, no new NOT NULL on existing rows |
| **Migrate** | release N, in the background | Backfill existing rows in idempotent, resumable batches (a job or command, not a loop inside the migration). Switch reads to the new shape. Verify: zero rows left unconverted, counts match |
| **Contract** | release N+1 or later | When no deployed code reads the old shape: stop writing it, then drop it, then add NOT NULL, unique, check, and foreign key constraints that the backfill made true |

Small tables (thousands of rows) and brand-new tables with no readers may do all three in one
migration. "Small" is measured on production, not guessed.

## Operation safety

| Operation | PostgreSQL | MySQL 8 InnoDB | Safe recipe |
|---|---|---|---|
| Create a table | safe | safe | One step |
| Add a nullable column, or one with a constant default | instant (11+) | instant (8.0.12+; any position 8.0.29+) | One step |
| Add a NOT NULL column without a default to a populated table | fails | silently fills implicit `0` / `''` values | Expand nullable → backfill → contract to NOT NULL |
| Add NOT NULL to an existing column | full scan under exclusive lock | table rebuild | Contract step. PostgreSQL: add `CHECK (col IS NOT NULL) NOT VALID`, `VALIDATE`, then `SET NOT NULL` (12+ skips the scan), then drop the check |
| Create an index on a large table | blocks writes unless `CONCURRENTLY` (not allowed inside a transaction) | online by default (`LOCK=NONE`) | PostgreSQL: concurrent build, outside a transaction; retry by dropping an `INVALID` leftover |
| Add a unique constraint | as index, plus duplicates fail | as index | Remove duplicates first (migrate step), then build the unique index concurrently |
| Add a foreign key to a large table | validates while locking both tables | copies the table unless `foreign_key_checks=0` | PostgreSQL: `ADD CONSTRAINT … NOT VALID`, then `VALIDATE CONSTRAINT` separately. MySQL: plan with the owner (low traffic or an online schema tool) |
| Add a check constraint | full scan under lock | validates every row while altering | PostgreSQL: `NOT VALID` then `VALIDATE`. MySQL: low-traffic window |
| Widen a `VARCHAR` | metadata only | in place if the length prefix stays 1 or 2 bytes (≤ 255 or > 255 bytes on both sides), else rebuild | One step, checked |
| Change a column type, narrow a type | rewrite | rebuild | New column → dual-write → backfill → switch reads → drop old (contract) |
| Rename a column or table | instant, but breaks running code | instant, but breaks running code | [Renames](#renames) |
| Drop a column or table | instant, but breaks code still reading it | instant (8.0.29+) | Contract step, owner approval, after code stops reading it |
| Drop an index | blocks unless `CONCURRENTLY` | online | PostgreSQL concurrent drop; MySQL `INVISIBLE` first |

When an engine-specific recipe needs raw SQL, keep it in the migration with a driver guard and
a note, and test it against that engine.

## Backfills

- A command or queued job, not the schema migration (small deterministic fixes may live in a
  migration when locking is understood).
- **Idempotent:** selects only rows still needing work (`WHERE new_col IS NULL`), so a rerun
  continues instead of redoing.
- **Bounded batches** keyed by primary key (1k–10k rows), each its own short transaction, with a
  pause between batches on hot tables. Never `OFFSET` pagination over a changing set.
- Writes through the same rules as the application (normalization, derived values), but without
  firing user-facing side effects (no emails, no webhooks).
- Logs progress and a final verification count; resumable after a crash.
- Reads switch to the new shape only after verification. Dual writes stay until the contract
  release.

## Locks and timeouts

- A DDL statement that waits for a lock blocks every query queued behind it. Set a short lock
  timeout in migrations so they fail fast instead of freezing the app, then retry:
  PostgreSQL `SET LOCAL lock_timeout = '5s'` inside the migration's transaction; MySQL
  `SET SESSION lock_wait_timeout = 5`.
- Long-running transactions and open cursors block DDL. Check for them before a large change.
- PostgreSQL runs migrations in a transaction, so a failed step rolls back; MySQL commits each
  DDL statement implicitly, so a failed multi-step migration leaves a half-applied state. Keep MySQL
  migrations to one DDL concern each.
- Large-table changes run in a low-traffic window, timed beforehand on a production-sized,
  anonymized copy. Online schema change tools (gh-ost, pt-online-schema-change) are a dependency
  decision for the owner.

## Renames

A rename is a contract change in disguise: running code still uses the old name.

1. Expand: add the new column (or table); write both old and new.
2. Migrate: backfill new from old; verify.
3. Switch reads to the new name; keep writing both.
4. Release, wait until no old code runs.
5. Contract: stop writing the old one, then drop it (owner approval).

For a table, a temporary view or synonym with the old name can bridge step 3 where the engine
supports updatable views. Enum values and polymorphic type aliases are renamed the same way.

## Destructive changes

Drop, rename, narrowing, deleting or rewriting data, and removing a constraint that protects
data all need **owner approval** (stop-and-ask in `feature-workflow`), and then:

- ship only as a contract step, after every code reference is gone (models, casts, resources,
  serializers, queries, reports, exports, scheduled jobs);
- confirm a restorable backup or point-in-time recovery exists, and how long restore takes;
- keep a copy of dropped data when it might be needed (archive table or export) unless retention
  rules require true deletion.

## Rollback and history

- Write a real `down` only when it is safe. A rollback that drops a populated column destroys
  data; say so in the migration and prefer a forward fix in production.
- Production never runs "fresh" or "wipe" commands.
- Squashing history into a schema dump is an owner decision; keep one dump per engine the tests
  use.
- Reference data comes from an idempotent seeder run on deploy (upsert by natural key), so reruns are harmless. Migrations only change structure and transform existing data.

## Testing migrations

- CI builds the schema from scratch on every run (all migrations, or dump plus migrations).
- Before merge: migrate, roll back, migrate again locally for reversible migrations.
- Raw, engine-specific DDL (checks, partial indexes, concurrent builds) is tested on the
  production engine, not only on an in-memory test database.
- For a large table, time the migration and the backfill on production-sized, anonymized data,
  and record the plan (window, expected lock time, abort criteria) in the PR.
