---
name: performance-ux
description: "Use when UI speed or feedback needs depth: budgets, measure-first, perceived performance, list and pagination thresholds, the four async states, slow or janky screens. React entry: react-performance. Not for component structure or tests."
---

# Performance & UX smoothness

Every interaction **feels instant** (feedback within 100 ms), routes meet their budget, and
nothing jumps. With a frontend pack, its performance skill (e.g. `react-performance`) is the
entry point. Read any `references/stack-*.md` a pack adds.

## Procedure A: building or changing UI

1. Classify each region: first paint, secondary, or below the fold; bounded or unbounded. Pick
   the list approach from the [thresholds](references/forms-and-lists.md#lists--tables).
2. Pick the feedback for each wait ([table](#feedback-by-expected-wait)).
3. Build the [four async states](#four-async-states-canonical) from shared components.
4. Forms: no double submit, busy label, input kept on error, focus on the first invalid field.
   [forms](references/forms-and-lists.md#forms)
5. Reserve space for async content (media dimensions, slots, fonts).
   [layout shift](references/perceived-performance.md#preventing-layout-shift-cls)
6. Server: paginate the unbounded, constant query count, only the fields the UI uses, slow work
   out of the request. [backend-performance](references/backend-performance.md)
7. Run the [checklist](#ux-smoothness-checklist) and the bundle budget `[enforce: bundle-budget script]`.

## Procedure B: something is slow (measure first)

1. State the symptom as a metric ("INP 450 ms on *Add item*, mobile").
2. Measure on a production build with throttling and realistic data
   ([tool per question](references/budgets-and-measurement.md#tool-per-question)).
3. Classify: network, server, JS, render, or perceived.
4. Fix the biggest contributor, one change at a time; re-measure; put before/after in the PR.
5. Add a guard (test, budget, or lint rule) when one is cheap.

Never add caching, memoization, virtualization, or workers "just in case": each needs a
measurement or a threshold from this skill.

## Budgets

LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1 (p75, mobile). Route initial JS ≤ 200 KB gzip (the only
gate). Server p95 ≤ 300 ms reads, ≤ 500 ms writes; ≤ 15 queries per request, constant as rows
grow; payload ≤ 100 KB. Lighthouse is optional and report-only.
[Full table and overrides](references/budgets-and-measurement.md#budgets)

## Feedback by expected wait

| Expected wait | Show |
|---|---|
| < 100 ms | The state change immediately; no indicator |
| 100 ms – 1 s | Busy state on the trigger; global progress bar only after ~250 ms |
| 1 – 10 s | Skeleton for content; spinner plus label ("Saving…") for actions |
| > 10 s, unknown, uploads | Determinate progress and cancel, or a background job plus notification |

- Delay indicators ~200–300 ms; once shown, keep them ≥ ~300 ms. Keep stale data visible while refreshing.
- Optimistic UI only per the [decision table](references/perceived-performance.md#optimistic-ui-decision-table),
  with rollback; never for money movement.
- Prefetch primary navigation on hover/focus and at most 2 likely next pages.
- Motion 150–250 ms, `transform`/`opacity` only, honour `prefers-reduced-motion`, mirror in RTL.

## Four async states (canonical)

| State | Requirement |
|---|---|
| **Loading** | Skeleton or busy control; on refresh keep the previous data |
| **Empty** | Why, plus the next action; "no results for this filter" offers to clear filters |
| **Error** | Human message plus **Retry**; keep input and loaded data |
| **Success** | Visible confirmation when not self-evident; sensible focus |

A UI missing any of the four is unfinished. Other skills link here instead of restating it.

## UX smoothness checklist

- [ ] Feedback within 100 ms; fast responses don't flash an indicator; skeletons match final size.
- [ ] Every async region has the four states; refreshing keeps stale data visible.
- [ ] No layout shift: media sized, async slots reserved, toasts overlay.
- [ ] Forms: no double submit, busy label, input kept, focus on the first invalid field.
- [ ] Lists follow the thresholds; query count constant; bundle budget passes.

References: [budgets-and-measurement](references/budgets-and-measurement.md),
[perceived-performance](references/perceived-performance.md), [forms-and-lists](references/forms-and-lists.md)
(canonical list thresholds), [assets-and-caching](references/assets-and-caching.md),
[backend-performance](references/backend-performance.md) (canonical server thresholds).
