# Engineering Principles

**Effort matches the task.** Tiny change (copy, rename, one small edit): just do it and run the related test. Normal change (a feature slice, a bug): a few-line plan, the entry skill, tests. Large or risky (new domain, money, auth, schema on live data): `feature-workflow` in full. Never slow a small task with ceremony.

Precedence: the owner's chat instructions > accepted ADRs and owner-requested `.ai/rules/` > this kit (pack over core) > vendor guidelines (e.g. Laravel Boost) > existing code patterns. New code follows the kit even where old code differs; don't refactor unrelated code. Where the kit is silent, follow the existing code and never add a second way.

`[enforce: …]` names the automatic check where one exists. If a tool or package a rule needs is missing, don't improvise a stopgap: propose it to the owner in one short message.

## Reuse, no near-duplicates
- Before writing a component, hook, action, query, or helper, search the code and installed packages. Extend before you add.
- NEVER copy-paste-and-tweak. Put variation into props/parameters, then a variant map, then composition. Extract on the second copy when both change for the same reason.

## File size
- Every hand-written file, tests included, is ≤ 300 lines; split by responsibility, never `part2` files. Exclusions (generated, migrations, data) live in `.ai/skills/feature-workflow/scripts/check-file-sizes.mjs`. [enforce: that script, `max-lines`]

## Design
- One reason to change per unit. UI renders, actions own business operations, controllers only translate I/O.
- No speculative abstraction, no unused options, no `utils`/`helpers` junk drawers. Names reveal intent.
- UI from Figma: `design-system-kit` builds the kit first, then `design-implementation` builds screens. Rebuild intent (semantic HTML, flex/grid, tokens, kit components); never copy layers or raw values. The design file is read-only: no Figma write tools unless the owner asks.

## Dependencies
- Non-trivial capability (roles, media, money, search, exports, i18n): check installed packages, then `package-first`.
- Never add, remove, or upgrade a dependency on your own. Approved = the owner approved it or named the package in chat.

## Security and data
- Validate input at the boundary, encode output, never build SQL, shell, or HTML from strings. Authorize every action on the server and scope data to the user or tenant.
- Secrets only in env; never log secrets, tokens, payment or personal data. No eval or weakened CSRF/CORS/TLS.
- Money in integer minor units, never floats. Writes that belong together run in one transaction. Retryable work is idempotent. Times in UTC.
- Money, auth, personal data, uploads, or admin surfaces: also follow `secure-coding`.
- Schemas follow `database-design`: NOT NULL by default, foreign keys with an explicit delete rule, indexes for real queries only.

## Errors and UX
- Never swallow an error. Users see actionable messages, never internals.
- Every async UI path has loading, empty, error, and success states. Every external call has a timeout.

## Agent boundaries
- Never delete, skip, or weaken a test to get green. Never bypass hooks. Never hand-edit generated files. Never disable a lint rule without approval (except a pack guideline's pre-approved hatch, with `-- <reason>`).
- Ask before: a new dependency, a destructive schema or data change, a public API or URL change, a new top-level folder. Otherwise decide sensibly and mention it.

## Done
Related tests green, `vendor/bin/pint --dirty` run on changed PHP, TypeScript and lint clean on changed frontend files, own diff reviewed.
