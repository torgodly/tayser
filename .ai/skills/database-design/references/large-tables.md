# Large tables

Contents: [Recognize them early](#recognize-them-early) · [Shape](#shape) · [Reading](#reading) ·
[Writing](#writing) · [Retention and archival](#retention-and-archival) ·
[Partitioning](#partitioning) · [Changing a large table](#changing-a-large-table) ·
[Monitoring](#monitoring)

Step 7 of the procedure in [SKILL.md](../SKILL.md). Query-time targets and pagination choice are
owned by [backend performance](../../performance-ux/references/backend-performance.md).

## Recognize them early

Estimate rows per year for every new table at design time and write the number in the PR.
Treat a table as large when it will pass about **10 million rows**, grows by more than a million
rows a month, or is append-only by nature: events, audit entries, ledger entries, status history,
notifications, logs, metrics, messages, imports.

## Shape

- 64-bit keys everywhere, including the foreign keys pointing at the large table.
- Narrow rows: move large or rarely read columns (long text, JSON payloads, documents) to a 1:1
  side table or to storage. Every row read pays for every column stored inline.
- The primary key plus the few indexes the listed queries need. Each extra index multiplies write
  cost and memory at this size.
- Store the tenant column and the time column the queries filter on directly on the table, so
  every hot query is a range scan on one index.
- Append-only where the domain allows it (history, ledger, events): inserts are cheap, updates
  and deletes on large tables are not.

## Reading

- Every query on a large table is bounded: by tenant, by a time range, by a parent, or by a
  page size.
- Paged lists use keyset (cursor) pagination on an indexed, deterministic sort with `id` as the
  tiebreaker. Deep `OFFSET` pages scan and discard every earlier row.
- No exact `COUNT(*)` on hot paths: show "more results", use a maintained counter, or the
  engine's row estimate.
- Dashboards and reports read summary tables refreshed by a scheduled job, not the raw table on
  every request.
- Exports and bulk reads stream in primary-key batches inside a job.

## Writing

- Insert in batches; keep each transaction short.
- Avoid hot rows: a single counter or balance row updated by every request serializes writers.
  Aggregate asynchronously, or keep per-period or per-shard rows that a job rolls up (balances
  that must be exact follow [financial integrity](../../secure-coding/references/financial-integrity.md)).
- Bulk updates and deletes run in primary-key batches with pauses, never as one statement over
  millions of rows.

## Retention and archival

- Decide the retention period at design time (see [retention](history-and-lifecycle.md#retention)).
- Prune with a scheduled job in bounded batches by primary key or time; on partitioned tables,
  drop whole partitions instead (instant, no bloat).
- Archive rows still needed for compliance or rare lookups to a cheaper store (archive table,
  data warehouse, object storage as compressed files) before deleting them from the hot table.

## Partitioning

Partition only when the need is measured: time-based retention on a very large table (roughly
100M+ rows), or queries that always filter on the partition key and suffer even with good
indexes. Partitioning is not a substitute for indexes, and it is recorded in an ADR.

| | PostgreSQL | MySQL 8 InnoDB |
|---|---|---|
| Typical scheme | Declarative `RANGE` on the time column, one partition per month | `RANGE` on the time column |
| Constraints | Unique and primary keys must include the partition key | Every unique key must include the partition key; **partitioned tables cannot have foreign keys** |
| Retention | `DETACH`/`DROP` a partition | `DROP PARTITION` |
| Operations | Create future partitions ahead of time (scheduled job or extension) | Same |

Because of these limits, partition append-only tables (events, logs, metrics, audit), not core
business entities that need foreign keys.

## Changing a large table

Follow [migration safety](migration-safety.md): online or concurrent operations, `NOT VALID`
constraints on PostgreSQL, short lock timeouts, batched backfills, and a timed rehearsal on
production-sized, anonymized data.

## Monitoring

- Table and index sizes per month, and the growth rate against the design estimate.
- Slow queries on the table (cumulative query time alerts in
  [backend performance](../../performance-ux/references/backend-performance.md#observability-production)).
- Unused and redundant indexes ([verifying indexes](keys-constraints-indexes.md#verifying-indexes)).
- PostgreSQL: autovacuum keeping up (dead tuples, table bloat) on tables with many updates or
  deletes. MySQL: history list length during long transactions.
