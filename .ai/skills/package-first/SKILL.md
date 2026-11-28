---
name: package-first
description: "Use when a task needs a non-trivial capability a mature package may solve (roles, media, wallets, PDF or Excel, search, payments, tables, charts, i18n), or when a dependency is added, replaced, upgraded, or removed. Native first, then the pre-vetted catalog, else a 5-bullet check; a short owner proposal; install; a one-line record. Not for using approved dependencies or trivial helpers."
---

# Package First

Use the platform if it does the job, else a mature package, else build it.

**Approval (kit-wide):** agents never add, remove, or upgrade a dependency on their own.
Approved means the owner approved the proposal, named the exact package in chat, or merged a
PR. At project start, an owner proposal puts the baseline packages in its one
proposal; use this skill for everything else.

**When:** the capability would take more than ~50 lines, touches security, money, identity, or
compliance, implements a standard (OAuth, WebAuthn, ISO 4217, E.164, ICU plurals), needs hard
UI behaviour (focus trap, virtualization, drag and drop, RTL), or handles a file format (PDF,
XLSX, images).

## Steps

1. **Native first.** Check the framework docs (Laravel: Boost `search-docs`), the "Built in"
   table of each catalog, and the manifests (a transitive dependency counts). If that covers
   the need, use it and stop.
2. **Catalog.** Read every `references/catalog-*.md` here
   ([catalog-general](references/catalog-general.md) plus pack catalogs). A listed pick is
   **pre-vetted**: once its "Needed when…" trigger holds, propose its name with one line of
   why. A rejected entry is not proposed without new evidence.
3. **Not in a catalog:** a quick check of at most 5 bullets per candidate (1–3 candidates, plus
   "build it" when the need is small). No scoring, no registry deep dive:
   - maintained: a release or commits in the last year; not deprecated or archived;
   - fits our versions: allows the installed framework and runtime majors;
   - license OK: MIT, BSD, Apache-2.0, ISC (anything else: owner decision);
   - no known unfixed security issue;
   - footprint: few dependencies, bundle size, no surprise infra (binaries, services).
4. **Propose, then stop** until approval. When the owner names the exact package, that is the
   approval: install it.
5. **Install** per the package's official guide. Caret on the major (`^8.5`); for 0.x npm
   packages `--save-exact`. Commit the lockfile, test your usage (not the package), and run the
   verify command. Publish config or migrations only when the docs require it.
6. **Record** one line for a runtime package in `docs/setup.md` → Dependencies
   (`` `vendor/pkg`: why. Approved by the owner, YYYY-MM-DD. ``) and regenerate the docs
   catalogs. No ADR per package: write one only for a significant, hard-to-reverse choice (the
   main framework or library for an area, a DTO layer, multi-tenancy). A wrong catalog row gets
   a `Kit feedback:` line in the report. Never edit installed skill files.

### Proposal

```markdown
### Package: <concern>
**Need:** <one sentence>. **Native checked:** <what> → not enough because <reason>.
**Pick:** `vendor/pkg`: <why> (catalog | maintained, fits Laravel 13 / PHP 8.4, MIT, light)
**Alternative:** <option or "build it">, not chosen because <reason>
**Infra or owner decision:** <binary on the server, hosted service, or "none">
**Install:** <official commands>
Approve?
```

## Decision rules

- **Don't add a package** when the platform does it (`Intl.*`, `crypto.randomUUID()`; Laravel
  `Http`, enums, `HasUlids`), when it is a trivial helper (write a purpose-named `lib` module
  with a test, never a `utils` dump), when it overlaps an existing dependency, when it is
  abandoned, when it is heavy for little value (a chart library for one sparkline), or when it
  forces an architecture change (ask the owner).
- **One package per concern** (dates, icons, toasts, HTTP, schemas, state, charts, PDF,
  spreadsheets, money, audit log, search, primitives). Replacing one means migrating every
  usage and removing the old package in the same change series.
- **Extend, don't fork:** configuration → documented extension points → composition → a thin
  adapter only at a swappable external boundary → an upstream PR plus a temporary patch → a
  fork (owner approval). Never edit `vendor/` or `node_modules/`.

## Enforcement

- Dependency commands ask the human first. [enforce: `dependency-guard.mjs` hook, review]
- Overlaps and unused packages: monthly report. [enforce: `node .ai/skills/package-first/scripts/check-overlap.mjs`, knip, composer-unused]


## Checklist

- [ ] Native options and existing dependencies checked
- [ ] Catalog pick, or the 5-bullet check for a package outside the catalogs
- [ ] Approval received before any install or upgrade
- [ ] Installed per official docs; lockfile committed; usage tested
- [ ] One-line record for a runtime package; catalogs regenerated
