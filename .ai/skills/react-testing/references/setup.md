# Frontend Test Baseline (Vite+ / Vitest 5)

Contents: How Vite+ exposes Vitest · Dev dependencies · `test` block · Setup file ·
Scripts, verify command, CI · Lint override for test files

an owner proposal installs this baseline after the owner approves its proposal (dependency
rule: `engineering-principles`). Check what is already present with `npm ls` and
`vite.config.ts` before proposing anything.

## How Vite+ exposes Vitest

| Fact | Detail |
| --- | --- |
| Runner | `vp test` runs the bundled Vitest **5.0.5**; it runs once by default (`vp test watch` for watch mode) |
| Imports | Runner APIs come from `vite-plus/test` (`describe`, `it`, `expect`, `vi`, `beforeEach`, `afterEach`); do not install `vitest` directly |
| Config | The `test` block of `vite.config.ts`; Vite+ advises against a separate `vitest.config.ts` |
| Plugins | The app's Vite plugins (React, React Compiler, Tailwind, Wayfinder, laravel) also load for tests, so components compile as in the app |
| Node | `^22.18.0 \|\| ^24.11.0 \|\| >=26.0.0` (jsdom 31 needs `^22.22.2` on Node 22) |
| Coverage provider | Must match the bundled runner exactly: `@vitest/coverage-v8@5.0.5` |
| Defaults that matter | `clearMocks: true` (v5 default), `restoreMocks: false`, `unstubGlobals: false`, `environment: 'node'` |

## Dev dependencies

| Package | Version (npm, 2026-11-08) | Why |
| --- | --- | --- |
| `@testing-library/react` | `^16.3.3` | `render`, `screen`, `renderHook`; peer: React 18/19 |
| `@testing-library/dom` | `^10.4.2` | Required peer of `@testing-library/react` 16 |
| `@testing-library/user-event` | `^14.6.8` | Realistic interactions (keyboard, pointer, clipboard) |
| `@testing-library/jest-dom` | `^7.0.1` | DOM matchers (`toBeDisabled`, `toHaveAccessibleName`, …), Vitest entry `@testing-library/jest-dom/vitest` |
| `jsdom` | `^31.0.0` | DOM environment |
| `@vitest/coverage-v8` | `5.0.5` (exact) | Coverage; must equal the bundled Vitest version (re-check with `npm ls vitest` after a Vite+ upgrade) |

Vite+ pulls `@testing-library/dom` and `@testing-library/user-event` in transitively;
declare them directly so upgrades cannot remove them.

**Why jsdom over happy-dom:** jsdom has the most complete, standards-faithful DOM and
accessibility tree, which Testing Library's role queries rely on. happy-dom is faster but
has more gaps; switch only if the suite outgrows its speed budget and the role queries
still pass.

**Why not Vitest Browser Mode by default:** it needs Playwright and a browser for every
component test. Behaviour that needs real layout goes to the stack's browser tests (e.g.
the Pest browser plugin), so component tests stay in jsdom for speed.

Versions are floors. The coverage provider is pinned exactly (`-E`), because it must match the bundled runner.

```bash
npm install --save-dev @testing-library/react@^16.3.3 @testing-library/dom@^10.4.2 \
  @testing-library/user-event@^14.6.8 @testing-library/jest-dom@^7.0.1 jsdom@^31.0.0
npm install --save-dev -E @vitest/coverage-v8@5.0.5
```

## `vite.config.ts` → `test` block

Import `configDefaults` next to `defineConfig` (both exported by `vite-plus`) and add the
block next to `lint` and `fmt`:

```ts
import { configDefaults, defineConfig } from 'vite-plus';

// inside defineConfig({ ... })
test: {
    environment: 'jsdom',
    include: ['resources/js/**/*.test.{ts,tsx}'],
    exclude: [...configDefaults.exclude, '.ai/**', '.claude/**', '.agents/**'],
    setupFiles: ['resources/js/test/setup.ts'],
    restoreMocks: true,
    unstubGlobals: true,
    env: { TZ: 'UTC' },
    coverage: {
        provider: 'v8',
        include: ['resources/js/{components,features,hooks,lib}/**/*.{ts,tsx}'],
        exclude: ['resources/js/components/ui/**', '**/*.test.{ts,tsx}'],
    },
},
```

Why `include` and `exclude`: the default
include `**/*.{test,spec}.?(c|m)[jt]s?(x)` globs dot-folders, so without them Vitest
collects kit and agent copies of `node:test` files under `.ai/`, `.claude/`, `.agents/`
and fails with "No test suite found". With both set, only `resources/js` tests run.

`vp test` also exits 1 when no test file exists. The inertia-react baseline (R4) therefore
ships `resources/js/lib/format.test.ts` with the `lib/` Intl formatters, so the suite is
never empty from the first test run; do not add `passWithNoTests`.

Coverage `include` follows the folder layout in
[folder-layout.md](../../react-components/references/folder-layout.md). Pages, layouts,
generated code (`resources/js/{actions,routes,wayfinder}`), vendored primitives
(`resources/js/components/ui`), and kit-installed tooling are outside coverage on purpose
(policy: [testing-strategy](../../testing-strategy/SKILL.md)). Coverage is report-only: no
thresholds. Add a `stores/` folder
if the project has one.

## `resources/js/test/setup.ts`

```ts
import '@testing-library/jest-dom/vitest';
import { cleanup } from '@testing-library/react';
import { afterEach } from 'vite-plus/test';

afterEach(() => {
    cleanup();
});
```

- `cleanup()` is explicit because Testing Library's automatic cleanup only registers when
  test globals are enabled, and this setup keeps `globals` off (explicit imports).
- The setup file is inside `tsconfig.json` → `include`, so the jest-dom matcher types load
  for `tsc --noEmit` (the approach the Vite+ Vitest 5 guide recommends).
- Add polyfills here only when a tested primitive needs a browser API jsdom lacks (e.g.
  `ResizeObserver`); prefer a browser test when the behaviour depends on layout.

## Scripts, verify command, CI

```json
"test": "vp test",
"test:coverage": "vp test --coverage",
"test:watch": "vp test watch"
```

- Run `npm test` before finishing frontend work; `npm run test:coverage` is an occasional report, never a gate.

## Lint override for test files

Merge these rules into the test-file override of the frontend lint block (the
inertia-react baseline in an owner proposal). The override enables the `vitest` plugin for test files only, root rules (e.g. `no-eval`)
still apply, and `max-lines` stays at the global 300 (test files obey the same limit).
A `describe` callback is one long function, so `max-lines-per-function` is off; test
names and fixtures are literals, so `react/jsx-no-literals` is off.

```ts
{
    files: ['resources/js/**/*.test.{ts,tsx}'],
    plugins: ['vitest'],
    rules: {
        'max-lines-per-function': 'off',
        'react/jsx-no-literals': 'off',
        'vitest/no-focused-tests': 'error',
        'vitest/no-disabled-tests': 'error',
        'vitest/expect-expect': 'error',
        'vitest/no-conditional-in-test': 'error',
        'vitest/no-identical-title': 'error',
        'vitest/valid-expect': 'error',
    },
},
```

These enforce "no committed `.only`/`.skip`", "every test asserts", "no logic in tests",
and "unique test names". `vitest/no-conditional-expect` also reports by default (a
warning, which fails when `denyWarnings: true`).
