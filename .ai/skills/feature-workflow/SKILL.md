---
name: feature-workflow
description: "Use when starting a code change bigger than a tiny edit: a feature, a bug fix, or a refactor. Sizes the task (Tiny: just do it; Normal: short plan; Large or risky: full procedure), sets the security tier, names the skill per step, collects stop-and-ask items into one question, and ends with verify and a report. Not for questions, docs-only edits, or single commands."
---

# Feature Workflow

## 1. Size the task

| Size | Signals | Do |
| --- | --- | --- |
| Tiny | Copy fix, rename, one small edit, a config value | Just do it and run the related test. No skill, no plan, no docs step unless a doc is now wrong. Stop reading here |
| Normal | One feature slice, a bug, a refactor in one area | [Normal path](#normal-path) |
| Large or risky | New domain, money movement, auth or roles, schema change on live data, Tier 2, more than ~5 slices | [Large path](#large-path) |

A mixed task is split: refactor first, then the feature.

## 2. Security tier (Normal and Large)

| Tier | The change… | Then |
| --- | --- | --- |
| 0 | Changes no input, output, permission, stored data, or dependency | Nothing extra |
| 1 | Adds or changes an endpoint, form, query, prop or API field, job, or rendered user content | Walk the [secure-coding checklist](../secure-coding/SKILL.md#checklist) only |
| 2 | Auth, sessions, roles, tenant data, admin screens, money, personal data, uploads or exports, outbound URLs, webhooks, tokens, secrets, CORS/CSP | Load `secure-coding`: security tests and a human-review flag in the report; for money, auth, or personal data also a threat model of ≤ 5 lines in the plan |

This is the canonical tier table (step A1). If unsure, use Tier 2.

## 3. Stop and ask only for

- a new, removed, or upgraded dependency (bring the `package-first` proposal);
- a destructive schema or data change;
- a public API or URL change;
- a missing design or product decision (two readings lead to different code, a state with no design and no kit default).

The guidelines' approvals still apply (new top-level folder, loosening a check, writing to Figma). Ask **once**, all items together, each with your recommendation, then wait. Everything else: decide sensibly and mention it in the report.

## Skills by step

Load a skill only at its step and only when its condition holds. Packs add `references/stack-*.md` here, binding the entry points below to pack skills; read them before you build.

| Step | Load | Only if |
| --- | --- | --- |
| A0, A3 | `design-system-kit` | A design file is the source and the kit lacks a token, component, icon, or font the frames use |
| A4 | `package-first` | A capability may need a package |
| A6 | Backend, schema, or API entry point (stack file), else `backend-architecture` / `database-design` | That layer changes |
| A7 | Frontend entry point (stack file), else `frontend-architecture` | UI code changes |
| A7 | `design-implementation`, after Figma `figma-design-to-code` | A design file is the source of the UI |
| A8 | `performance-ux` or its pack skill | A list, query, heavy import, or new screen |
| any | `testing-strategy` | The test layer or amount is unclear |

## Normal path

1. **Understand.** Restate the goal and 2–5 acceptance criteria, including one unhappy path. Assign the tier.
2. **Orient and reuse.** Trace the closest existing feature. Grep the domain noun and role, and decide: reuse, extend, compose, then new.
3. **Plan in a few lines:** files, tests, done-check. Ask the stop-and-ask items, if any.
4. **Build** with the entry skill. Write a test per acceptance criterion and decision (test first when the behaviour is clear). Split files as you write them (≤ 300 lines).
6. **Finish** (below).

**Bug:** reproduce it (exact steps, logs), write a failing test at the symptom layer, find the root cause ([debugging](references/debugging.md)), make the minimal fix, grep for the same pattern elsewhere, and record a gotcha in the feature doc when the cause was non-obvious. NEVER guess-fix.

**Refactor:** (C1) write the invariant and the contracts that must not change (routes, props, signatures, schema); (C2) run the covering tests green first, adding characterization tests if thin; then make one mechanical change at a time, rerunning tests. Delete every old copy and update every caller. Tests change only in imports and paths: a changed assertion means behaviour changed, so stop.

## Large path

Do the Normal path with these additions:

- **A1 Understand.** 3–7 acceptance criteria covering invalid input, an unauthorized user, empty data, a failed request. Tier written in the plan.
- **A3 Reuse table** in the plan ([planning-slices](references/planning-slices.md)). Unclear UI choice: [component-design](../frontend-architecture/references/component-design.md).
- **A4 Packages.** Run `package-first` for a non-trivial capability; install nothing before approval.
- **A5 Slices.** Thin vertical slices, schema first ([planning-slices](references/planning-slices.md)); a ≤ 5-line threat model only for money, auth, or personal data. Send the plan with the stop-and-ask items once, and wait.
- **Each slice:** A6 backend (one action per operation, thin transport, migration with both relationship sides and the factory), A7 frontend (generic parts first; from a design: `design-implementation`), then the verify loop.
- **A8 Performance/UX:** the four async states, no N+1, bundle cost of new imports, keyboard basics, RTL and i18n when the product needs them.

## Finish (all paths except Tiny)

1. Run the narrowest tests, then the checks for what changed (`vendor/bin/pint --dirty`, `php artisan test --compact`, `npm run types:check`, `npm run check`). Fix the first failure and rerun.
2. When UI files changed, run the design residue scan ([verification](references/verification.md)).
3. Never report done while a check is red or skipped; say what could not run.
4. Walk the short checklist in [verification](references/verification.md) and send its report.

Commit or open a PR only when asked: one logical change per commit, the project's convention (else Conventional Commits). Never `--no-verify`, never force-push a shared branch.
