# Systematic Debugging

Use this in Workflow B (bug fix), or whenever a test fails for a reason you don't
understand. The goal is the **root cause**: the first place where reality differs from
intent.

## Contents
- The loop
- Techniques by situation
- Where to put the regression test
- Common root-cause categories
- Stop signs

## The loop

1. **Observe.** Collect facts before you form a theory: the exact error and stack
   trace, the input, the environment, recent changes (`git log -p` on the involved
   files), logs, the failing request and response.
2. **Reproduce reliably.** Get a deterministic reproduction, ideally a single failing
   test. If the bug is intermittent, find the variable: time, order, concurrency, data,
   cache, environment.
3. **Minimize.** Remove inputs and steps until the reproduction is as small as possible.
   The smaller it is, the more obvious the cause.
4. **Hypothesize.** Write down one specific, falsifiable hypothesis ("the total is
   wrong because the discount is applied after tax").
5. **Test the hypothesis.** Use the cheapest experiment that can prove it wrong: an
   assertion, a log line, a debugger breakpoint, a REPL call. Change one thing at a time.
6. **Confirm the root cause.** Ask "why?" until the answer is something you can fix
   that would prevent the whole class of bug, not just this instance.
7. **Fix and clean up.** Apply the minimal fix and remove every temporary log line and
   debug statement.

## Techniques by situation

| Situation | Technique |
| --- | --- |
| It worked before | `git bisect` between a known good and a known bad commit, with the failing test as the check |
| Wrong value somewhere in a pipeline | Log or assert the value at each boundary, and binary-search for where it first turns wrong |
| Only fails in the full suite | Test-order dependence: run the test alone, then with its neighbours, and look for shared state (DB, cache, globals, time) |
| Intermittent | Freeze time and randomness, check for missing awaits or race conditions, and run the test in a loop |
| Only in production | Compare config, env, data shape, and versions; read logs with request/correlation IDs; reproduce with production-like data (anonymized) |
| Error swallowed or vague | Find the catch that hides it, add context, and let it surface |
| UI renders wrong | Check the data first (props/response payload), then state, then markup and styles |
| UI stale after a mutation | Work through the caches in order: (1) did the follow-up reload include the changed field, or did a partial reload skip it; (2) is it a load-once/shared value the client never re-requests; (3) is it deferred data the visit didn't reload; (4) is a prefetch or client cache entry still un-invalidated; (5) is a server cache or denormalized column (e.g. a cached wallet balance) stale after the write. E.g. Inertia: `only`, `Inertia::once()` + `->fresh()`, deferred groups, `cacheTags` + `router.flushByCacheTags()` |
| Performance bug | Measure before you change anything (query log, profiler, browser performance panel); fix the biggest cost first |

Framework tooling example (Laravel Boost): `last-error`, `read-log-entries`,
`browser-logs`, and the read-only `database-query` tool.

## Where to put the regression test

- First write the test at the **symptom layer** (what the user sees), before the cause is
  known. After you find the root cause, add a test at the **owning layer** (the unit or
  action where the cause lives), or move the symptom test there if it then adds nothing.
  An action test beats a full HTTP test when the bug lives in a business rule. An endpoint
  test is right when the bug is in validation, authorization, or serialization.
- If the layer has no test runner, test at the nearest installed layer and record
  "pending" (see `testing-strategy`). Never skip the regression test.
- Name the test after the behaviour, not the ticket: "refund cannot exceed the amount
  paid", not "fix bug 123".
- Assert the specific wrong outcome that was observed, so the test would have caught it.
- Run it before the fix and confirm it fails with the expected message. A test that
  passes before the fix proves nothing.

## Common root-cause categories

- **Boundary input**: null or empty values, zero, negatives, Unicode/RTL text, very long
  strings, time zones, daylight-saving changes, leap days.
- **State and order**: stale cache, missing invalidation, race conditions, retries that
  are not idempotent, events processed out of order.
- **Contract drift**: frontend and backend disagree on a field name, type, or nullability;
  generated types are out of date.
- **Authorization or scoping**: a query not scoped to the user or tenant, or a policy
  that is missing or not called.
- **Configuration**: environment differences, missing env keys, cached config.
- **Precision**: floats used for money, rounding at the wrong step, integer overflow.
- **Swallowed errors**: an empty catch or a fallback that hides the real failure.

## Stop signs

Stop and rethink, or ask the owner, when:
- you have changed more than three things and still don't understand the cause;
- the fix needs a new dependency, a schema change, or loosening a rule;
- you are tempted to add a sleep or retry, or to catch and ignore, to make it "work";
- the "bug" may be intended behaviour: confirm the expected result first.

When the cause was non-obvious, record it as a gotcha in the project docs
so the next agent does not rediscover it.
