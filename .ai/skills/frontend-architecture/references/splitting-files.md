# Splitting an oversized frontend file

The owner's rule: no hand-written frontend file exceeds **300 physical lines** (what the editor and `wc -l` show, blank lines and comments included). The limit is a design tool: it forces one responsibility per file and makes reuse natural.

## When to split

Split when ANY of these is true, even below 300 lines:

- The file passes ~200 lines and you are about to add more.
- A function/component passes 120 counted lines.
- The file's name needs "and" to describe it (`invoice-list-and-filters`).
- A section of markup has its own state, or appears twice.
- You scroll past state/effect code to find the markup (logic is crowding render).
- A pure calculation is hard to test because it lives inside a component.

## Procedure

1. **List responsibilities.** Write one line per job the file does: "renders table", "holds filter state", "maps API rows to view rows", "status → color map", "row actions menu".
2. **Pick seams.** Each responsibility that is not "orchestrate the others" becomes a candidate file.
3. **Extract in this order** (cheapest and safest first):

   | Order | What | Target file (same folder unless noted) | Notes |
   | --- | --- | --- | --- |
   | 1 | Types and interfaces | per the pack's convention (e.g. React pack: the feature's `types.ts` once 2+ files use them) | Types used by 2+ features go to the shared `types`. |
   | 2 | Static data: option lists, maps, column configs | per the pack's convention (e.g. the feature's `constants.ts`) | Keep variant style maps with the component. |
   | 3 | Pure functions | feature `lib/<purpose>.ts` | Name by purpose (`group-invoices-by-month.ts`), never `utils.ts`. Add unit tests. |
   | 4 | Stateful logic | `use-<purpose>.ts` (hook/composable) | Returns a small named API (`{ filters, setFilter, reset }`), never markup. |
   | 5 | Markup sections | `<name>-<part>.tsx` subcomponents | Pass data and callbacks as props; keep them presentational when possible. |

4. **Leave an orchestrator.** The original file wires the hook to the subcomponents. Aim for < 100 lines.
5. **Decide placement.** Extracted pieces stay in the same feature. Move one to a shared layer only if a second feature needs it now and it has no domain knowledge (see [component-design](component-design.md)).
6. **Re-check.** Lint passes (size, boundaries), behaviour unchanged (tests green), no new duplication, doc-comment summaries on new exports and catalogs regenerated.

## Worked example (labelled React example; same shape in any stack)

Before: `invoice-list.tsx`, 340 lines: types (25), status color map (20), filter state + URL syncing (60), grouping by month (35), table markup (120), row action menu (60), empty state (20).

After:

```
features/billing/
├── components/
│   ├── invoice-list.tsx            # 70 lines: orchestrator
│   ├── invoice-list-filters.tsx    # 60 lines: filter controls, props in, callbacks out
│   ├── invoice-table.tsx           # 90 lines: table markup
│   └── invoice-row-actions.tsx     # 55 lines: row menu
├── hooks/
│   └── use-invoice-filters.ts      # 55 lines: filter state ↔ URL query
├── lib/
│   └── group-invoices-by-month.ts  # 30 lines: pure, unit-tested
├── constants.ts                    # status → badge variant map
└── types.ts                        # Invoice view types
```

The empty state was NOT extracted as a new file: the shared `EmptyState` component already existed in the catalog, so the 20 lines became a 4-line usage.

## Choosing between subcomponent, hook, and function

| The code… | Extract as |
| --- | --- |
| returns markup | subcomponent |
| holds state, effects, subscriptions, or event handlers, and returns data/callbacks | hook/composable |
| takes inputs and returns outputs with no state or side effects | pure function |
| is a fixed lookup table or list | constant |
| only describes shapes | type |

A hook that wraps a single state variable with no logic is noise: inline it. A subcomponent that only forwards all its props to one child is noise: use the child directly.

## Anti-patterns (never)

- `component-part-1.tsx` / `component-part-2.tsx`, or splitting at an arbitrary line.
- Moving code into a catch-all `utils`, `helpers`, or `common` file.
- Squeezing formatting (long lines, removed blank lines) to fit the count; the formatter owns layout.
- Adding a lint-disable comment for `max-lines` or `max-lines-per-function`.
- Extracting a subcomponent that needs 10+ props from its parent: the seam is wrong. Move the related state into the child, or extract a hook first.
- Creating a "god hook" that returns 15 values: split it by concern like a component.
- Promoting a piece to the shared layer "in case someone needs it".

## Generated and vendored files

Generated code (typed routes, API clients) and registry-vendored primitives (e.g. shadcn/ui components added by its CLI) are excluded from the size rule; the single exclusion list lives in feature-workflow's `check-file-sizes.mjs` (`engineering-principles`). When you customize a vendored primitive heavily, wrap it in a shared composite instead of growing the vendored file. A primitive you write by hand is normal code: the 300-line rule applies.
