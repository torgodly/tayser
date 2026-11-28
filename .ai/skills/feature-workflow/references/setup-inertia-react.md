# Baseline: Inertia + React pack

## Contents
- Stack assumptions
- Items
- Notes per item (commands and config snippets)
- Zero-plugin fallback

Setup items for the Inertia + React stack. Every item that adds a package or file needs a one-line owner OK first. Versions are floors; the package manager resolves the current release.

## Stack assumptions: verify before relying on them

- The Laravel pack is installed too (Wayfinder routes, `lang/`, server-side i18n): `test -f artisan && composer show laravel/wayfinder`.
- Inertia v3 with the Vite plugin: `npm ls @inertiajs/react @inertiajs/vite`.
- vite-plus runs lint, format, and tests (`vp check`, `vp test`): `npm ls vite-plus`.
- `package.json` has `"type": "module"` (the kit plugin and its self-test are ES modules): `node -p "require('./package.json').type"`.
- npm is the package manager (`core-pm`): `test -f package-lock.json`.

## Items

| ID | Item | Needed by | Present when | Kind | Install / wire |
|---|---|---|---|---|---|
| inertia-react-tooling | `tailwindcss` and `@tailwindcss/vite` ≥ 4.2; `vite-plus` pinned to an exact version | Logical-utility rule (`inset-s-*`); alpha plugin API | `npm ls tailwindcss vite-plus` shows tailwindcss ≥ 4.2, and `package.json` pins `vite-plus` without `^`/`~` | runtime-dep (Tailwind, only if < 4.2), dev-dep (pin) | [Note](#inertia-react-tooling) |
| inertia-react-primitives-choice | One primitives library: new project → shadcn's default (Base UI); existing Radix project → Radix. Also: toast component, Arabic-capable font | `react.md` (one library, never mixed) | The baseline ADR (`0002`) names the library | decision | Record in the baseline ADR (`0002`) |
| inertia-react-shadcn | shadcn initialised with RTL; base primitives added | `react.md` primitives rule; `frontend/logical-tailwind` | `test -f components.json && command grep -q '"rtl": true' components.json` | runtime-dep: `@base-ui/react` (or `radix-ui`), `class-variance-authority`, `cn`, `lucide-react`, `tw-animate-css` | [Note](#inertia-react-shadcn) |
| inertia-react-i18n | `i18next` + `react-i18next`, `lang/frontend/{locale}/common.json`, `lib/i18n.ts`, `withApp` providers | No-literals rule (`t()`), Arabic plurals | `npm ls i18next react-i18next && test -d lang/frontend` | runtime-dep: `i18next`, `react-i18next` | [Note](#inertia-react-i18n) |
| inertia-react-i18n-cli | `i18next-cli` (extract `--ci`, status, typed keys) | Missing-key detection | `npm ls i18next-cli` | dev-dep (optional) | `npm install -D i18next-cli` |
| inertia-react-format | `resources/js/lib/format.ts` + `lib/format.test.ts` | "Numbers, money, dates only via `lib/format.ts`"; keeps the test suite non-empty | `test -f resources/js/lib/format.ts && test -f resources/js/lib/format.test.ts` | decision (numbering system `latn` or `arab`) | [Note](#inertia-react-format) |
| inertia-react-lint | oxlint block: React, jsx-a11y, import rules, app rules scoped to `resources/js/**` | Every `[enforce: lint]` tag in `react.md` | `command grep -q "'jsx-a11y'" vite.config.ts` | config | [Note](#inertia-react-lint) |
| inertia-react-lint-plugin | Kit plugin wired from `.ai/skills/react-components/scripts/frontend-lint.js`, with its self-test | `frontend/layer-boundaries`, `frontend/logical-tailwind`, `frontend/no-arbitrary-colors` | `command grep -q frontend-lint.js vite.config.ts && npm pkg get scripts.lint:plugin-test` prints a command | config | [Note](#inertia-react-lint) and [scripts](#inertia-react-scripts) |
| inertia-react-tsconfig | `noUncheckedIndexedAccess`, `noImplicitOverride`, `noFallthroughCasesInSwitch`, `resolveJsonModule` | Strict TypeScript; typed translation keys | `npx tsc --showConfig \| command grep -q '"noUncheckedIndexedAccess": true'` | config | [Note](#inertia-react-tsconfig) |
| inertia-react-test-deps | Testing Library, jsdom, coverage provider; the full `test` block and setup file | Component and hook tests (`react-testing`) | `npm ls @testing-library/react jsdom` | dev-dep | [react-testing setup](../../react-testing/references/setup.md) (keep this file's `include`/`exclude`) |
| inertia-react-palette | Token-only palette (`--color-*: initial`) | Raw-palette ban (tokens only) | `command grep -q -- '--color-\*: initial' resources/css/app.css` | config (required when a design file is the source, else optional) | [Note](#inertia-react-palette) |
| inertia-react-kit-preview | Dev-only kit preview page (`/dev/kit`, registered only when `app()->isLocal()`): every kit component in every variant and state, light/dark, LTR/RTL. No Storybook by default | `design-system-kit` verification; visual comparison with Figma | `test -f resources/js/pages/dev/kit.tsx` | file (recommended, only when a design file is the source) | `design-system-kit` [stack mechanics §8](../../design-system-kit/references/stack-inertia-react.md). Keep it out of the catalogs and the bundle budget: [note](#inertia-react-kit-preview) |

Bootstrap builds no shared composites: the first feature that needs one builds it with its tests ([folder-layout](../../react-components/references/folder-layout.md) lists them).

## Notes per item

### inertia-react-tooling

```bash
npm install tailwindcss@^4.2 @tailwindcss/vite@^4.2    # only if below 4.2
npm install -D -E vite-plus@<installed version>        # pin exactly
```

The plugin self-test (`npm run lint:plugin-test`) runs in every verify when lint runs, so a vite-plus bump that breaks the alpha plugin API is caught.

### inertia-react-shadcn

```bash
npx shadcn@4.23.0 init -t laravel -b base --rtl     # Radix: -b radix
npx shadcn@4.23.0 add direction button input label field empty spinner skeleton dialog dropdown-menu tooltip
npx shadcn@4.23.0 add toast --dry-run               # the registry's own toast; sonner only if absent
```

- `components.json` aliases: `@/components`, `@/components/ui`, `@/lib`, `@/lib/utils`, `@/hooks`. `lib/utils.ts` keeps re-exporting `cn` (pin `cn` exactly while it is pre-1.0).
- The CLI may emit `start-*`/`end-*`: fine inside `components/ui/*` (linted for colors only); never in hand-written code.
- Add the design system's Arabic-capable family to `--font-sans` and the Vite `fonts` option.
- Providers (`DirectionProvider`) are wired in `withApp`: [i18n-rtl §4](../../react-components/references/i18n-rtl.md).

### inertia-react-i18n

```bash
npm install i18next@^27 react-i18next@^18
mkdir -p lang/frontend/en lang/frontend/ar
echo '{}' > lang/frontend/en/common.json && echo '{}' > lang/frontend/ar/common.json
```

The starter `app.tsx` sets Inertia progress `color: '#4B5563'`, a raw color the residue gate flags: change it to the registry's role variable, `color: 'var(--primary)'`, while editing that file (Tailwind does not emit `--color-*` variables declared with `@theme inline`). Frontend wiring (`lib/i18n.ts`, `withApp`, shared-prop types, usage): [i18n-rtl](../../react-components/references/i18n-rtl.md). Server side (locale enum, middleware, the `translations` once prop, `<html lang dir>`): the `laravel-i18n` item and [stack-laravel-i18n](../../backend-architecture/references/stack-laravel-i18n.md).

### inertia-react-format

Create `resources/js/lib/format.ts` from [i18n-rtl §6](../../react-components/references/i18n-rtl.md), then this test (it runs on Vitest's default `node` environment, so it needs no test dependencies):

```ts
// resources/js/lib/format.test.ts
import { describe, expect, it } from 'vite-plus/test';

import { formatDate, formatMoney, formatNumber } from './format';

describe('format', () => {
    it('uses the chosen numbering system', () => {
        expect(formatNumber(1234.5, 'en')).toBe('1,234.5');
        expect(formatNumber(1234.5, 'ar')).not.toMatch(/[٠-٩]/); // flip if the owner picks 'arab'
    });

    it('converts minor units with the currency fraction digits', () => {
        expect(formatMoney(1999, 'USD', 'en')).toBe('$19.99');
        expect(formatMoney(12345, 'LYD', 'en')).toContain('12.345');
    });

    it('formats dates in the given time zone', () => {
        expect(formatDate('2026-01-15T00:00:00Z', 'en', { dateStyle: 'medium', timeZone: 'UTC' })).toBe('Jan 15, 2026');
    });
});
```

### inertia-react-lint

Merge into `vite.config.ts` `lint`. `plugins` replaces oxlint's defaults, so the defaults are listed. App rules are scoped to `resources/js/**`, so configs and kit scripts are not hit. No `options.typeCheck` (experimental); `tsc --noEmit` stays the type gate.

```ts
lint: {
    plugins: ['eslint', 'typescript', 'unicorn', 'oxc', 'import', 'react', 'jsx-a11y'],
    jsPlugins: ['./.ai/skills/react-components/scripts/frontend-lint.js'],
    categories: { correctness: 'error' }, // React Compiler + jsx-a11y correctness rules
    ignorePatterns: [
        // keep the existing list; mirror the exclusions of check-file-sizes.mjs. Remove a starter
        // `resources/js/components/ui/*` entry: the last override lints primitives for colors only
        '.ai/**', '.claude/**', '.agents/**', '.cursor/**', '.junie/**',
    ],
    options: { denyWarnings: true, typeAware: true, reportUnusedDisableDirectives: 'error' },
    settings: {
        'jsx-a11y': { components: { Button: 'button', Input: 'input', Textarea: 'textarea', Label: 'label', Link: 'a' } },
        react: { linkComponents: [{ name: 'Link', linkAttribute: 'href' }], formComponents: ['Form'] },
    },
    rules: {
        'max-lines': ['error', { max: 300, skipBlankLines: false, skipComments: false }], // physical lines, tests included
        'no-empty': 'error',
        'import/no-duplicates': 'error',
        'typescript/consistent-type-imports': 'error',
        'typescript/no-explicit-any': 'error',
    },
    overrides: [
        {
            files: ['resources/js/**'],
            excludeFiles: ['resources/js/components/ui/**'],
            rules: {
                'max-lines-per-function': ['error', { max: 120, skipBlankLines: true, skipComments: true, IIFEs: true }],
                'max-depth': ['error', { max: 4 }],
                'max-params': ['error', { max: 3 }],
                complexity: ['error', { max: 15 }],
                'no-console': ['error', { allow: ['warn', 'error'] }],
                'no-restricted-imports': ['error', { paths: [{
                    name: 'react',
                    importNames: ['useMemo', 'useCallback', 'memo', 'forwardRef'],
                    message: 'React Compiler memoizes; ref is a prop. Pre-approved hatch: react-components/references/react-compiler.md',
                }] }], // add other heavy-import bans to this same list
                'react/rules-of-hooks': 'error',
                'react/exhaustive-deps': 'error',
                'react/rule-suppression': 'error',
                'react/unsupported-syntax': 'error',
                'react/no-deriving-state-in-effects': 'error',
                'react/only-export-components': ['error', { allowConstantExport: true }],
                'react/function-component-definition': ['error', { namedComponents: 'function-declaration', unnamedComponents: 'arrow-function' }],
                'react/no-array-index-key': 'error',
                'react/jsx-no-useless-fragment': 'error',
                'react/button-has-type': 'error',
                'react/no-danger': 'error',
                'react/jsx-no-target-blank': 'error',
                'react/jsx-pascal-case': 'error',
                'react/self-closing-comp': 'error',
                'react/jsx-boolean-value': 'error',
                'react/jsx-curly-brace-presence': 'error',
                'react/no-react-children': 'error',
                'react/no-clone-element': 'error',
                'react/jsx-no-literals': ['error', {
                    noStrings: true,
                    ignoreProps: true,
                    allowedStrings: ['·', '/', '|', '-', '–', '—', '*', ':', '(', ')', '%', '+'],
                    restrictedAttributes: ['placeholder', 'title', 'alt', 'aria-label', 'aria-description', 'aria-placeholder', 'label'],
                }],
                'jsx-a11y/anchor-ambiguous-text': 'error',
                'import/no-cycle': 'error',
                'typescript/consistent-type-definitions': ['error', 'type'],
                'typescript/no-non-null-assertion': 'error',
                'unicorn/filename-case': ['error', { case: 'kebabCase' }],
                'frontend/layer-boundaries': 'error',
                'frontend/logical-tailwind': 'error',
                'frontend/no-arbitrary-colors': 'error',
            },
        },
        { files: ['resources/js/**'], excludeFiles: ['resources/js/pages/**'], rules: { 'import/no-default-export': 'error' } },
        { files: ['**/*.d.ts'], rules: { 'typescript/consistent-type-definitions': 'off' } }, // module augmentation needs interface
        { files: ['**/*.test.ts', '**/*.test.tsx'], rules: { 'max-lines-per-function': 'off', 'react/jsx-no-literals': 'off' } },
        { // CLI primitives (components/ui): token colors only, so design variants cannot add raw values
            files: ['resources/js/components/ui/**'],
            rules: { 'max-lines': 'off', 'no-empty': 'off', 'import/no-duplicates': 'off', 'typescript/consistent-type-imports': 'off', 'typescript/no-explicit-any': 'off', 'frontend/no-arbitrary-colors': 'error' },
        },
    ],
},
```

Later overrides win, so the `*.d.ts`, test, and `components/ui` overrides stay last (primitives then report only `frontend/no-arbitrary-colors`). The Laravel starter's `pages/welcome.tsx` fails (size, colors, literals): replace or delete it in the same change.

### inertia-react-tsconfig

In `compilerOptions`: `"noUncheckedIndexedAccess": true`, `"noImplicitOverride": true`, `"noFallthroughCasesInSwitch": true`, `"resolveJsonModule": true`. Keep `"strict": true`. Confirm with `npx tsc --showConfig` (a commented-out flag does not count), then `npm run types:check`.

### inertia-react-palette

After shadcn init, add `--color-*: initial;` to `@theme` so only design-system colors exist. Re-add `--color-black` and `--color-white` if primitives use them (e.g. an overlay's `bg-black/50`), then click through every page. Without a design file, skip it if the owner wants the default palette. With a design file it is required, and `design-system-kit` (Step 4) performs it while writing the theme.

### inertia-react-kit-preview

The page imports every kit component, so keep it out of the gates that measure product code:

- Catalogs: add `"ignore": ["resources/js/features/kit-preview/**"]` to each `catalogs.frontend` entry in `docs/docs.config.json`, and `resources/js/pages/dev/**` plus `resources/js/features/kit-preview/**` to `coverageIgnore`.
- Bundle budget: `BUNDLE_EXCLUDE_PAGES=/pages/dev/` on the budget step lists the page as excluded instead of failing the route budget.

## Zero-plugin fallback

Use it when the owner rejects JS plugins, or when a vite-plus upgrade breaks `frontend-lint.js` (remove it from `jsPlugins`, drop the three `frontend/*` rules and the `lint:plugin-test` script). Put these overrides after the `resources/js/**` override. Each one replaces `no-restricted-imports` for its files, so repeat the React `paths` entry inside it.

```ts
{
    files: ['resources/js/components/**', 'resources/js/hooks/**', 'resources/js/lib/**'],
    rules: { 'no-restricted-imports': ['error', {
        paths: [/* same React entry as above */],
        patterns: [
            { group: ['@/features/**', '@/pages/**', '@/layouts/**'], message: 'Shared code must not depend on features, pages, or layouts.' },
            { regex: '^@/(actions|routes|wayfinder)(/|$)', message: 'Shared code must not import Wayfinder; accept URLs as props.' },
        ],
    }] },
},
{
    files: ['resources/js/features/**'],
    rules: { 'no-restricted-imports': ['error', {
        paths: [/* same React entry as above */],
        patterns: [
            { group: ['@/pages/**', '@/layouts/**'], message: 'Features must not import pages or layouts.' },
            { regex: '^(\\.\\./){2,}', message: 'Do not climb out of the feature; use @/ aliases for shared code.' },
        ],
    }] },
},
```

The fallback cannot catch lib → hooks, page → page, or barrel files, and has no RTL or color checks: reviewers check those by hand (`[enforce: review]`).
