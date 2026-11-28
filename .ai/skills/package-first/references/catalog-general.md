# Vetted catalog: cross-stack tooling

Pre-vetted: propose by name with one line of why. One tool per concern. Tools run through
`npx` add no dependency.

| Concern | Pick | Needed when… | Notes / avoid |
| --- | --- | --- | --- |
| Secret scanning | GitHub secret scanning + push protection | Always (repo setting) | Without it: `gitleaks` in CI |
| Duplicate code | `jscpd` via a pinned `npx --yes jscpd@5.4.2` | Optional nightly report | Never a gate unless the owner decides |
| Unused code and deps (JS/TS) | `knip` via `npx` | Monthly hygiene | PHP: composer-unused (stack catalog) |
| Overlapping deps | `scripts/check-overlap.mjs` (kit script) | Monthly hygiene | Packs add `scripts/overlap-*.json` |
| Bundle budget | The frontend pack's budget script (e.g. `react-performance` `check-bundle-budget.mjs`) | Any project with a JS bundle | `size-limit` only when no pack script exists |
| Lab performance | Lighthouse CI `@lhci/cli` | Optional: public pages | Report-only |
| E2E browser tests | **Playwright** `@playwright/test` | First critical user journey | A pack may route it through its runner (Laravel: Pest browser plugin). One E2E runner |
| Automated a11y checks | `@axe-core/playwright` | With E2E tests | Catches part of WCAG; also test by keyboard |
| Git hooks | `lefthook` | Optional; CI stays the gate | Over `husky` |
| Commit message lint | `@commitlint/cli` | Only if changelogs come from commits | Otherwise skip |
