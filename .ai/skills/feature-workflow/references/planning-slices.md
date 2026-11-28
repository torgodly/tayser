# Planning Thin Vertical Slices

For the Large path. A Normal task needs only a few plan lines: files, tests, done-check.

## What a slice is

The smallest change that delivers **one observable behaviour end to end** and ends green. It
crosses every layer it needs (data, action, route, UI, tests); it never builds one layer at a
time. Right-sized: one sentence without "and", roughly 2–8 files, the verify command passes
after it lands.

## Order

1. **Walking skeleton:** the happy path with the simplest data, proving the wiring.
2. **Rules:** validation, authorization, business rules, one decision per test.
3. **States:** empty, error, loading, not found, conflict.
4. **Variations:** filters, sorting, pagination, bulk actions.
5. **Polish:** performance, accessibility, RTL/i18n, copy.

Too big? Split by operation (create, list, update, delete), by rule, or by data variation.
A schema change is its own slice, first; on a populated table, expand → migrate → contract
([migration-safety](../../database-design/references/migration-safety.md)).

## Example

Feature: "Merchants can issue refunds." Bad: all tables, then all actions, then all screens,
then tests. Good:

```
1. Full refund of a paid order: table, IssueRefund action, endpoint, button, tests
2. Authorization: only the order's merchant can refund it (policy + tests)
3. Validation: refund ≤ amount paid; error states in the UI
4. Partial refunds: amount input, remaining balance shown
5. Refund history on the order page, with empty state and pagination
```

## Plan template

```markdown
## Goal
<who can do what, and why>

## Acceptance criteria
1. Given … when … then … (include invalid, unauthorized, empty, failure)

## Tier
<0 | 1 | 2> because <reason>. Money, auth, or personal data: a threat model of ≤ 5 lines (secure-coding).

## Reuse
| Need | Found | Decision |
| --- | --- | --- |
| Confirm dialog | components/confirm-dialog | reuse |
| Money input | components/form/amount-input | extend: `max` prop |
| Refund logic | — | new: actions/IssueRefund |

## Slices
### 1. <one-sentence behaviour>
- Files / Tests / Done when

## Questions for the owner (asked once, before coding)
- <stop-and-ask items, each with a recommendation, or "none">
```

Send the plan with the questions and wait when a stop-and-ask item is open. Otherwise proceed
and include the plan in the report.
