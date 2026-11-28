# Determinism, Speed, and Flaky Tests

## Determinism toolbox

| Source | Rule | Examples (labelled) |
| --- | --- | --- |
| Outbound network | Block every un-faked request suite-wide; fake each endpoint explicitly | Laravel `Http::preventStrayRequests()` + `Http::fake([...])`; JS: mock the fetch boundary per test |
| Clock | Freeze or travel in each test that reads time; pin `TZ` and locale in the test env | Laravel `freezeTime()`, `travelTo()`; Vitest `vi.useFakeTimers()` + `vi.setSystemTime()` |
| Random values / IDs | Fix the generator when the value is asserted; otherwise assert the format | Laravel `Str::createRandomStringsUsing()`; seeded faker |
| Sleep, retries, backoff | Fake sleep; assert the requested delays | Laravel `Sleep::fake()`; fake timers in JS |
| Database state | Fresh state per test (transaction rollback or migrate fresh); each test creates its data | Laravel `LazilyRefreshDatabase` |
| Global/static state | Reset after each test; avoid static caches in app code | container reset per test; module mocks restored |
| Parallel runs | Per-process DB, cache prefix, and temp dirs; no fixed ports or file names | Pest `--parallel`; Vitest worker isolation |
| Async UI | Await every async assertion; wait by condition | Testing Library `findBy*`; E2E auto-waiting assertions |
| Ordering | Run the suite in random order in CI at least nightly | PHPUnit/Pest `--order-by=random`; Vitest `--sequence.shuffle` |

## Speed budgets

| Scope | Budget | When exceeded |
| --- | --- | --- |
| Unit test | < 10 ms | Look for hidden I/O |
| Integration/feature test | < 100 ms typical, flag > 500 ms | Profile: password hashing cost, seeding, real I/O, N+1 |
| Component test | < 100 ms | Large trees rendered; mock heavy children only if they are tested elsewhere |
| E2E test | < 10 s | Too many steps: move edge cases down a layer |
| Local affected-tests loop | < 30 s | Use test impact analysis / watch mode |
| Full PR pipeline | ≤ 10 min wall clock | Parallelize, then shard by measured time |

Procedure when slow:
1. Measure: list the 10 slowest tests (e.g. Pest `--profile`; Vitest reports slow tests).
2. Fix the most common cause first; it usually affects the whole suite.
3. Only then add parallelism or sharding. Commit timing data so shards stay balanced.
4. Never delete or skip a test to save time without owner approval.

## Flaky-test policy

**Definition:** a test that both passes and fails on the same code.

### Procedure

1. **Detect.** CI marks a failure that passes on re-run as a suspected flake. Record it;
   do not just re-run and forget.
2. **Reproduce.** Run the test alone and in a loop (e.g. Pest `--repeat=50` or
   `->repeat(50)`; Vitest `vp test --repeats=50`), with random order and in parallel.
3. **Classify** the cause with the table below. A flake that is really a race in product
   code is a **product bug**: fix the product, keep the test.
4. **Quarantine** only if it blocks others and the fix takes longer than one working day:
   - skip it with a reason string: `Quarantined: <issue link>, owner <name>, expires <date ≤ 14 days>`;
   - open an issue with the failure output and reproduction rate;
   - at expiry, fix it or ask the owner to delete it.
5. **Fix the root cause** and remove the skip in the same change. Re-run the loop to
   prove stability.

### Common causes

| Cause | Signal | Fix |
| --- | --- | --- |
| Real time | Fails near midnight, month end, DST | Freeze the clock; pin time zone |
| Order dependence | Fails only in the full suite | Remove shared state; each test builds its data |
| Parallel collision | Fails only with parallel runs | Per-process resources; unique names |
| Async not awaited | Fails on slow machines | Await assertions; wait for conditions |
| Network or third party | Timeouts, rate limits | Fake the boundary |
| Unordered results | Asserts list order without `ORDER BY` | Sort in the query or assert without order |
| Random data collision | Unique constraint violations sometimes | Factory sequences; unique generators |
| Animation/transition timing (E2E) | Clicks miss moving elements | Auto-waiting locators; disable animations in test env |

### Forbidden "fixes"

- Blanket retries (e.g. Pest `->flaky()`, `--retry`, Vitest `retry`) to turn CI green.
- Raising timeouts without finding what is slow.
- Adding sleeps.
- Deleting or permanently skipping the test.

The one allowed retry: an E2E job may retry a test **once** when the failure is at an
infrastructure boundary you do not control (browser launch, runner network), and the
retry must be reported in the CI summary so it stays visible.
