# Verification, Final Checklist, and Report

The kit's one final checklist. Other skills keep at most 5 items that only they own; this file
routes to them by change type. Tiny changes skip it: run the related test and say so.

## Contents
- Verify loop
- File-size check
- Design residue scan
- Final checklist
- Report template

## Verify loop

```
run checks -> read the FIRST failure -> fix its cause -> rerun that check -> repeat
```

1. Run the tests for the changed files, then the relevant suite.
2. Run the checks for what changed (`vendor/bin/pint --dirty`, `php artisan test --compact`, `npm run types:check`, `npm run check`). If there is none, run
   lint, formatter, types, and tests one by one, and list it under *Needs owner*.
3. Format only the files you changed. Rerun generators; never hand-edit their output.
4. For UI changes, open the page and try the happy path and one error path.

Never "fix" a check by deleting, skipping, or weakening it. A disable comment is allowed only
for a hatch a pack guideline pre-approves, or an approved gate marker (e.g.
`design-residue-ignore`), each with `-- <reason>`. A flaky check gets one rerun, then goes in
the report.

## File-size check

```bash
node .ai/skills/feature-workflow/scripts/check-file-sizes.mjs              # whole project
node .ai/skills/feature-workflow/scripts/check-file-sizes.mjs a.tsx b.php  # only these files
node .ai/skills/feature-workflow/scripts/check-file-sizes.mjs --exclude 'config/media-library.php'
```

Zero-dependency Node, run in place, exit 1 on a violation. The exclusion list at the top of the
script is the only one (lint configs can `import { EXCLUDE_GLOBS }`). A project exclusion is an
`--exclude` argument in the verify command; never edit the kit script. `--hook` checks only the
file a Claude Code edit touched. A file over 300 lines gets split by responsibility:
[frontend](../../frontend-architecture/references/splitting-files.md),
[backend](../../backend-architecture/SKILL.md).

## Design residue scan

Whenever UI files changed:

```bash
node .ai/skills/design-implementation/scripts/scan-design-residue.mjs              # changed + untracked files
node .ai/skills/design-implementation/scripts/scan-design-residue.mjs resources/js/features/orders
```

It finds design-export residue (layer ids, temporary asset URLs, raw colors, Figma font
strings, arbitrary pixels, spacers, absolute-heavy markup). Fix every hit or justify it in the
report; with the CI gate on, an unavoidable hit carries `design-residue-ignore -- <reason>`.

Duplication: grep the repo for 2–3 distinctive lines of each new block before you finish. The
nightly jscpd report is informational only.

## Final checklist

- [ ] Every acceptance criterion has a test (bug fixes: one that failed before the fix), and the suite is green.
- [ ] No test was deleted, skipped, or weakened; tests pending a missing runner are listed.
- [ ] The verify command passes (file sizes included), or what could not run is said.
- [ ] Reuse was checked: no near-duplicates, no speculative options, no debug output or stray TODOs.
- [ ] Docs that `docs:affected` names are updated and the catalogs regenerated.

Then check each row your change hits. With a pack, the stack entry skill's checklist covers the
area (the stack file names it); the core source applies only where no pack does.

| If you changed… | Also confirm | Source when no pack covers it |
|---|---|---|
| UI | Four async states; keyboard and labels; RTL and translated copy; residue scan clean | [performance-ux](../../performance-ux/SKILL.md), [accessibility](../../frontend-architecture/references/accessibility.md) |
| UI from a design file | Kit components at mapped nodes; visual loop done; design-vs-rule conflicts built to the rule and listed | [design-implementation](../../design-implementation/SKILL.md) |
| UI kit or tokens from a design | Tokens from design variables or listed gaps; `docs/design-system.md` updated | [design-system-kit](../../design-system-kit/SKILL.md) |
| Backend operation | One action per operation; thin transport; server-side authorization; transactions; no N+1 | [backend-architecture](../../backend-architecture/SKILL.md) |
| API endpoint | Request validation → one action → API resource; API tests for auth, validation, not found, success | [api-design](../../backend-architecture/references/api-design.md) |
| Tier 1 | The [secure-coding checklist](../../secure-coding/SKILL.md#checklist) items it touches; negative tests | (checklist only) |
| Tier 2 | Security tests for the risks it touches (threat-model rows, when money, auth, or personal data); flagged for human review | [secure-coding](../../secure-coding/SKILL.md) |
| Money | Minor units, idempotency, ledger and audit entries | [financial-integrity](../../secure-coding/references/financial-integrity.md) |
| Schema or data | NOT NULL default; foreign keys with a delete rule; expand → migrate → contract on populated tables; factory updated | [database-design](../../database-design/SKILL.md) |
| Dependency manifest | Owner approval, recorded in one line; audits pass | [package-first](../../package-first/SKILL.md) |

Stack files (`references/stack-*.md`) add **Final checklist rows** for their stack.

## Report template

```markdown
**Done:** <one sentence: what now works>
**Tier:** <0 | 1 | 2> (Tier 2: flagged for human review)
**Changed:** <files or areas; new files marked>
**Tests:** <added/updated>; suite <green | counts>; pending: <layer + reason, or none>
**Verify:** <verify command ✓, or what did not run and why>
**Docs:** <docs touched, or "no trigger hit">
**Decisions:** <choices you made without asking>
**Needs owner:** <approvals, open questions, or "none">
```
