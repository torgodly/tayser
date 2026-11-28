# Stack add-on: Inertia + React (Tailwind v4, shadcn/ui)

Contents
- Stack assumptions: verify before relying on them
- 1. Where kit files go
- 2. The theme file
- 3. Dark mode and RTL mechanics
- 4. shadcn primitives: add, theme, edit
- 5. Figma variants → `cva`
- 6. Icons, fonts, assets
- 7. Code Connect for React
- 8. Kit preview page (verification surface)
- 9. Verify

Paths, syntax, and snippets for `design-system-kit` in this pack. Component code style (named
exports, `cn()`, `ref` as a prop, no memo hooks) comes from `react-components`; this file adds
only what the kit needs.

## Stack assumptions: verify before relying on them

| Assumption | Check |
| --- | --- |
| Tailwind ≥ 4.2; theme in `resources/css/app.css` | `npm ls tailwindcss`; `command grep -n "@theme" resources/css/app.css` |
| shadcn initialised with RTL and CSS variables | `command grep -n '"rtl": true' components.json`; `command grep -n '"cssVariables": true' components.json` |
| Dark variant declared | `command grep -n "custom-variant dark" resources/css/app.css` |
| `cva` and `cn` present; one icon package | `npm ls class-variance-authority lucide-react`; `command grep -n iconLibrary components.json` |
| Fonts through the laravel-vite-plugin `fonts` option | `command grep -n "fonts" vite.config.ts` |
| Code Connect CLI (only with an Organization or Enterprise plan, owner-approved) | `npm ls @figma/code-connect`; `test -f figma.config.json`; plan recorded in `docs/design-system.md` |

Missing shadcn, i18n, or the lint plugin → propose it to the owner first.

## 1. Where kit files go

| Kit part | Path |
| --- | --- |
| Theme (all token values) | `resources/css/app.css`. Past 300 lines → `resources/css/tokens/{primitives,roles,scales}.css` imported at its top |
| Primitives (registry, themed) | `resources/js/components/ui/<name>.tsx` (CLI-managed) |
| Shared composites | `resources/js/components/<name>.tsx` |
| Custom icons | `resources/js/components/icons/<name>-icon.tsx` |
| Logos and brand marks | SVG components in `resources/js/components/` (e.g. `app-logo-icon.tsx`, as the Laravel starter kits do) |
| Raster images and screen assets | `resources/images/` (kit assets at its root, screen assets in `resources/images/<feature>/`), imported from code so Vite fingerprints them |
| Self-hosted font files (licensed) | `resources/fonts/`, loaded with the `local` font provider |
| Code Connect templates | Next to the component: `resources/js/components/ui/button.figma.ts`; `figma.config.json` at the repo root |
| Kit preview (optional) | `resources/js/pages/dev/kit.tsx` + `resources/js/features/kit-preview/components/` (§8) |
| Kit docs | `docs/design-system.md` (template in this skill's `templates/`) |

## 2. The theme file

Order: primitives (plain variables, no utilities) → roles per mode → roles exposed with
`@theme inline` → static scales in `@theme` → palette reset. Values below are placeholders.

```css
@import 'tailwindcss';
@import 'tw-animate-css';

@custom-variant dark (&:is(.dark *));

:root {
    /* Primitives (Figma: Primitives). Never referenced by components. */
    --palette-blue-600: #2563eb;
    --palette-blue-400: #60a5fa;
    --palette-gray-950: #030712;
    --palette-white: #ffffff;

    /* Roles, light mode (Figma: Color / Light) */
    --background: var(--palette-white);
    --foreground: var(--palette-gray-950);
    --primary: var(--palette-blue-600);
    --primary-foreground: var(--palette-white);
    --success: …;
    --success-foreground: …;
    --radius: 0.5rem;
}

.dark {
    /* Roles, dark mode (Figma: Color / Dark): the same names, new values */
    --background: var(--palette-gray-950);
    --foreground: var(--palette-white);
    --primary: var(--palette-blue-400);
    --primary-foreground: var(--palette-gray-950);
}

@theme {
    --color-*: initial; /* only design tokens exist (re-add white or black if primitives need them) */
    --font-sans: 'Latin Family', 'Arabic Family', ui-sans-serif, system-ui, sans-serif;
    --text-heading-1: 2rem;
    --text-heading-1--line-height: 1.25;
    --text-heading-1--letter-spacing: -0.01em;
    --text-heading-1--font-weight: 600;
    --shadow-card: 0 1px 2px 0 rgb(0 0 0 / 0.06);
    --ease-standard: cubic-bezier(0.2, 0, 0, 1);
    --transition-duration-fast: 120ms;
    --z-index-dialog: 50;
}

@theme inline {
    --color-background: var(--background);
    --color-foreground: var(--foreground);
    --color-primary: var(--primary);
    --color-primary-foreground: var(--primary-foreground);
    --color-success: var(--success);
    --color-success-foreground: var(--success-foreground);
    --radius-sm: 0.25rem; /* explicit steps from Figma when the registry's formula doesn't match */
    --radius-md: 0.375rem;
    --radius-lg: var(--radius);
}

:root:lang(ar) {
    --text-heading-1--letter-spacing: 0; /* only when the design has an Arabic style or locale mode */
}
```

- Theme namespaces used here: `--color-*`, `--font-*`, `--text-*` (with `--line-height`,
  `--letter-spacing`, `--font-weight` sub-keys), `--radius-*`, `--shadow-*`, `--ease-*`,
  `--transition-duration-*` (`duration-fast`), `--z-index-*` (`z-dialog`), `--breakpoint-*`,
  `--container-*`, and the single `--spacing` base (keep the default `0.25rem` on a 4 px grid).
- Roles that change per mode go in `@theme inline` (they point at runtime variables); static
  values go in `@theme`.
- After shadcn init, the generated role list is the starting point: keep every role the
  primitives use, set each from Figma, and add the design's extra roles with the same pattern.
- The registry may generate colors in `oklch()`. Keep the designer's exact color: a lossless
  conversion, or hex.

## 3. Dark mode and RTL mechanics

- Dark mode = the `dark` class on `<html>`. Reuse the starter kit's appearance mechanism when the
  project has one (a cookie plus an inline script that sets the class before paint, so SSR shows
  no flash). Otherwise the owner picks: system only, or a toggle stored in a cookie.
- RTL: `dir` and `lang` on `<html>` from the server; `DirectionProvider` wraps the app
  ([react-components i18n-rtl](../../react-components/references/i18n-rtl.md)). Kit components
  use logical utilities (`ms-`, `pe-`, `inset-s-`, `text-start`) [enforce: `frontend/logical-tailwind`].
- Directional icons: `rtl:-scale-x-100` (a horizontal flip keeps asymmetric glyphs upright).
- A direction-dependent token value: `[dir='rtl'] { … }` in the theme, or an `rtl:` utility.

## 4. shadcn primitives: add, theme, edit

1. Add: `npx shadcn@<pinned version> add <name>`. A new runtime package in the diff needs owner
   approval (`package-first`).
2. Theme through role values first. Most of a design is reached without touching the file.
3. Then edit the primitive's `cva` once for the design's variants and sizes (§5). This is the
   "edit once for a project-wide default" case in
   [folder-layout](../../react-components/references/folder-layout.md). Raw colors there are
   caught: the baseline lints `components/ui/**` with `frontend/no-arbitrary-colors` only (CLI
   output uses role classes), and the residue scan covers the folder
   `[enforce: frontend/no-arbitrary-colors, scan-design-residue]`. The logical-utility rule
   skips CLI output, so review your edits there for `ms-`/`pe-` instead of `ml-`/`pr-` `[enforce: review]`.
4. List edited primitives in `docs/design-system.md`. Re-adding one with `--overwrite` drops the
   edits, so re-apply them from that list.
5. Never create `button-brand.tsx` or a wrapper that only renames props. A link styled as a
   button stays `<Link className={buttonVariants()}>`.

## 5. Figma variants → `cva`

Example: Figma `Button` with `Variant` (Primary, Secondary, Outline, Ghost, Danger, Brand),
`Size` (S, M, L), `State` (Default, Hover, Pressed, Focused, Disabled), `Show icon` + `Icon`, and
a `Label` text property.

| Figma | Code |
| --- | --- |
| Variant Primary / Secondary / Outline / Ghost / Danger | `variant`: `default` / `secondary` / `outline` / `ghost` / `destructive` (registry names) |
| Variant Brand | new key `brand` on the role `brand` / `brand-foreground` |
| Size S / M / L | `size`: `sm` / `default` / `lg`, heights and padding from the design |
| State Hover, Pressed, Focused, Disabled | `hover:`, `active:`, `focus-visible:`, `disabled:` classes; no prop |
| Show icon + Icon | the icon passed as a child (the registry button spaces child icons); no boolean |
| Label | `children`, translated by the caller |

```tsx
const buttonVariants = cva('…registry base classes…', {
    variants: {
        variant: {
            default: 'bg-primary text-primary-foreground hover:bg-primary-hover',
            secondary: '…',
            outline: '…',
            ghost: '…',
            destructive: '…',
            brand: 'bg-brand text-brand-foreground hover:bg-brand/90',
        },
        size: { sm: 'h-8 px-3', default: 'h-10 px-4', lg: 'h-12 px-6' },
    },
    defaultVariants: { variant: 'default', size: 'default' },
});
```

A hover color the designer defined as its own variable becomes a role (`primary-hover`); an
opacity step is fine only when the design's hover value equals it. The Figma → code value map
goes in the docs component map, not in code comments.

## 6. Icons, fonts, assets

- Icons: the project's one icon package (usually `lucide-react`, named imports). Custom icons:

```tsx
import type { ComponentProps } from 'react';

/** Receipt glyph from the design's custom icon set. */
export function ReceiptIcon({ className, ...props }: ComponentProps<'svg'>) {
    return (
        <svg viewBox="0 0 24 24" width={24} height={24} fill="none" stroke="currentColor" aria-hidden className={className} {...props}>
            <path d="…paths exactly as exported…" />
        </svg>
    );
}
```

- Fonts: the laravel-vite-plugin `fonts` option with the design's families, used weights only,
  and `subsets: ['arabic', 'latin']`: [assets-and-bundles](../../react-performance/references/assets-and-bundles.md#fonts-laravel-vite-plugin-fonts-option--fonts-blade-directive).
  Then put the families in `--font-sans` (§2).
- Images: kit composites import them from `resources/images/` (from `components/`:
  `import emptyInbox from '../../images/empty-inbox.svg'`, or the project's image alias if it has
  one) and set `width`, `height`, and a translated `alt`.

## 7. Code Connect for React

Only with an Organization or Enterprise Figma plan, after one test mapping succeeds
([component-mapping](../../design-system-kit/references/component-mapping.md) §4). Otherwise
skip this section: the component map in `docs/design-system.md` is the mapping, and nothing
here is installed.

Simple mappings need nothing here: label `React`, source = repo path, componentName = export
name. Template files need one owner-approved item with three parts: the dev dependency
`@figma/code-connect`, a `FIGMA_ACCESS_TOKEN` CI secret, and a lint override for `*.figma.ts`.

```json
{ "codeConnect": { "include": ["resources/js/**/*.figma.ts"], "label": "React", "language": "tsx" } }
```

- Types: `resources/js/types/code-connect.d.ts` containing
  `/// <reference types="@figma/code-connect/figma-types-no-require" />` (leave
  `compilerOptions.types` alone).
- Lint: templates need a default export, so add an override after the `resources/js/**` ones:
  `{ files: ['resources/js/**/*.figma.ts'], rules: { 'import/no-default-export': 'off' } }`.
- Template (property names exactly as `get_context_for_code_connect` returns them):

```ts
// url=https://www.figma.com/design/<fileKey>/<fileName>?node-id=<node-id>
// source=resources/js/components/ui/button.tsx
// component=Button
import figma from 'figma';

const instance = figma.selectedInstance;
const variant = instance.getEnum('Variant', {
    Primary: 'default', Secondary: 'secondary', Outline: 'outline', Ghost: 'ghost', Danger: 'destructive', Brand: 'brand',
});
const size = instance.getEnum('Size', { S: 'sm', M: 'default', L: 'lg' });
const label = instance.getString('Label');
const icon = instance.getInstanceSwap('Icon');
const iconSnippet = icon && icon.type === 'INSTANCE' ? icon.executeTemplate().example : undefined;

export default {
    example: figma.code`<Button variant="${variant}" size="${size}">${iconSnippet}${label}</Button>`,
    imports: ["import { Button } from '@/components/ui/button'"],
    id: 'button',
    metadata: { nestable: true },
};
```

- Check a file: `npx figma connect parse --file resources/js/components/ui/button.figma.ts`.
  CI on pull requests that touch `*.figma.ts`: `npx figma connect publish --dry-run
  --exit-on-unreadable-files`; on the main branch the same without `--dry-run`. Both read
  `FIGMA_ACCESS_TOKEN` from the CI secret.

## 8. Kit preview page (verification surface)

Default workbench: one dev-only page, no dependency. It renders every kit component in every
variant and state, and toggles light/dark and LTR/RTL, so it can be compared with each component
set's Figma screenshot. It needs owner approval in the kit proposal (a new route).

- Route, local only: `if (app()->isLocal()) { Route::inertia('dev/kit', 'dev/kit'); }` in
  `routes/web.php`. Never import its Wayfinder route: it does not exist outside local.
- `pages/dev/kit.tsx` composes one section per component from
  `features/kit-preview/components/<name>-preview.tsx` (each ≤ 120 lines).
- List variants with type checks, so a removed variant breaks the build:
  `const variants = ['default', 'secondary', 'outline', 'ghost', 'destructive', 'brand'] satisfies NonNullable<VariantProps<typeof buttonVariants>['variant']>[];`
  Render names as expressions (`{variant}`), never JSX literals.
- The toolbar sets `dark` and `dir` on `<html>` in event handlers (never at module level: SSR),
  updates `DirectionProvider`, and restores both on unmount.
- Keep it out of the checks: `resources/js/pages/dev/**` and `features/kit-preview/**` go in
  `coverageIgnore` (`docs/docs.config.json`), out of the catalogs and the bundle budget (the
  `inertia-react-kit-preview` baseline item wires this).
- Link the page from `docs/design-system.md`.
- Storybook only when the catalog's "Component workbench" trigger holds.

## 9. Verify

`npm run check`, `npm run types:check`, `npm test`, then the kit preview in both modes and
directions against the Figma screenshots. Code Connect templates: the parse command above.
