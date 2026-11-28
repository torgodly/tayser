# Stack add-on: Inertia + React + Tailwind v4

Contents
- 1. Verify first
- 2. MCP parameters
- 3. Translation into Tailwind v4 and the kit
- 4. Kit components and Code Connect
- 5. Where the code goes
- 6. Flows in Inertia
- 7. States
- 8. Responsive
- 9. RTL
- 10. Assets with Vite
- 11. Motion
- 12. Verification loop and residue checks

The procedure is in the core [SKILL](../SKILL.md). This file gives this stack's utilities, paths,
and APIs. Components are written per `react-components` (entry point for React UI).

## 1. Verify first

| Assumption | Check |
| --- | --- |
| Tailwind ≥ 4.2 (logical `inset-s-*`, `pointer-fine:`) | `npm ls tailwindcss` |
| shadcn registry and theme variables | `components.json`; `@theme inline` in `resources/css/app.css` |
| Kit lint plugin wired | `frontend/no-arbitrary-colors`, `frontend/logical-tailwind` in `vite.config.ts` |
| Vite asset types | `/// <reference types="vite/client" />` in `resources/js/types/` |
| Pest browser plugin (for the loop on signed-in pages) | `composer show pestphp/pest-plugin-browser` |

Missing baseline → propose it to the owner. Missing kit components or tokens → `design-system-kit`.

## 2. MCP parameters

`get_design_context` and `get_motion_context`: `clientFrameworks: "react"`,
`clientLanguages: "typescript,css"`. The reference code is already React + Tailwind, which makes
it tempting to paste. Don't: it uses Tailwind arbitrary values for every number, absolute
positioning, Figma font strings, and `data-node-id` traces (see the core
[mcp-workflow](mcp-workflow.md) reading table).

## 3. Translation into Tailwind v4 and the kit

| Figma | Write | Never |
| --- | --- | --- |
| Horizontal auto layout, gap 12, centered | `flex items-center gap-3` | `flex gap-[12px] items-center content-stretch` |
| Vertical auto layout, gap 16 | `flex flex-col gap-4` | `space-y-[16px]`, spacer `div`s |
| Wrap | `flex flex-wrap gap-x-4 gap-y-3` | Rows of separate flex containers |
| Cards in rows | `grid gap-4 sm:grid-cols-2 lg:grid-cols-3`, or `grid-cols-[repeat(auto-fill,minmax(16rem,1fr))]` | A wrapper per row |
| Hug | No width class | `w-fit` everywhere |
| Fill, in a row | `flex-1 min-w-0` | `w-[343px]` |
| Fill, in a column | Nothing (flex columns stretch) | `w-full` on each child |
| Page content width (layout grid) | The project's container: `mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8` or its `Container` component | `w-[1200px]` |
| Fixed-width text block | `max-w-prose` | `w-[560px]` |
| Padding 16 / 24, start-only padding | `px-6 py-4`, `ps-4` | `pl-4`, `p-[24px]` |
| Space between | `justify-between` | Margins that push |
| True overlay (badge) | Parent `relative`; child `absolute -top-1 -inset-e-1` | `left-[38px] top-[-4px]` |
| Sticky header | `sticky top-0 z-…` plus `scroll-pt-…` on the scroll container | `fixed` with a hard-coded offset |
| Text style | A typography token: `text-sm font-medium`, or a project token such as `text-amount` (`--text-amount`, `--text-amount--line-height` in `@theme`) | `text-[14px] leading-[20px] font-['Inter:Medium']` |
| Color variable `primary` | `bg-primary text-primary-foreground` (shadcn variables) | `bg-[#2563eb]`, `bg-[var(--primary,#2563eb)]` |
| Layer opacity on a color | `bg-primary/10` | `opacity-10` on a wrapper |
| Inside stroke / outside stroke | `border border-border` / `ring-1 ring-border` | `shadow-[inset_0_0_0_1px_#e5e7eb]` |
| Radius, shadow | `rounded-lg`, `shadow-sm` (or project tokens) | `rounded-[10px]`, `shadow-[0px_1px_3px…]` |
| Background blur | `backdrop-blur-sm` | Arbitrary filters |
| Image fill (Fill / Fit) | `<img className="aspect-video w-full object-cover" width height>` / `object-contain` | `size-full` inside a fixed box |
| Truncate / max lines | `truncate` / `line-clamp-2`, with `min-w-0` on the flex child | Fixed heights |

## 4. Kit components and Code Connect

- `get_code_connect_map` gives `codeConnectName` and `codeConnectSrc`: import that component with
  the `@/` alias, never a copy. Primitives live in `components/ui/` (shadcn), shared composites
  in `components/`.
- Variant properties become the component's `cva` variant props (`<Button variant="outline"
  size="sm">`). How the kit maps Figma variants to `cva` is `design-system-kit`'s stack file.
- A link that looks like a button: `<Link href={show.url(invoice.id)} className={buttonVariants()}>`.
  Trigger composition: Base UI's `render` prop or Radix's `asChild`, whichever the registry
  uses ([component-patterns](../../react-components/references/component-patterns.md)).
- A missing primitive → `npx shadcn@latest add <name>` (owner approval if it pulls a new
  package). Never hand-roll it in the page.

## 5. Where the code goes

| Design part | Path |
| --- | --- |
| The frame (one screen) | `pages/<domain>/<screen>.tsx`: default export, thin, composes regions |
| A region (header block, filters, table, summary card) | `features/<domain>/components/<region>.tsx` |
| A repeated item (row, card) | `features/<domain>/components/<item>.tsx`, rendered from data |
| App shell parts in the frame (sidebar, top bar) | Already in `layouts/`; reuse, never rebuild per page |
| A generic piece a second domain needs | `components/` |

Components stay ≤ 120 lines; split by region, not by Figma layer. Full table:
[react-components](../../react-components/SKILL.md).

## 6. Flows in Inertia

| Figma interaction | Code |
| --- | --- |
| Navigate to a frame | `<Link href={show.url(invoice.id)}>`; `prefetch` on primary navigation |
| Open overlay | The kit `Dialog`, `Sheet`, `Popover`, or `DropdownMenu` with local `open` state; a linkable overlay keeps its state in the URL query |
| Swap or change to (tabs, toggles) | Local state or the kit `Tabs`; tabs that should survive a reload use the URL query |
| Scroll to | `<a href="#section">`, with `scroll-mt-…` on the target under a sticky header |
| Back | `<Link href={index.url()}>` to the parent page |
| Submit | `<Form {...store.form()}>` with its `processing` and `errors` |
| Multi-step flow | Ask: one page per step (one action each) or one form with steps |

Routes come from named Wayfinder imports (`import { show } from '@/routes/invoices'`).

## 7. States

| State | This stack |
| --- | --- |
| Loading secondary data | `<Deferred data="stats" fallback={<StatsSkeleton />} rescue={…}>` ([react-performance](../../react-performance/SKILL.md)) |
| Busy submit, field errors | `<Form>` render props `processing` and `errors`, shown through the kit field components |
| Empty, error | The shared `EmptyState` and `ErrorState` from `components/` (missing → build once there, not per page) |
| Hover, focus, disabled, invalid | The primitive's own classes; custom elements use `hover:bg-muted`, `focus-visible:ring-2 focus-visible:ring-ring`, `disabled:opacity-50`, `aria-invalid:border-destructive` |
| Current page | `aria-current="page"` on the active `Link`, styled from that attribute |
| Not permitted | The shared `auth.can` abilities ([state-with-inertia](../../react-components/references/state-with-inertia.md)) |

## 8. Responsive

- Default breakpoints (Tailwind v4): `sm` 40rem, `md` 48rem, `lg` 64rem, `xl` 80rem, `2xl`
  96rem. Project breakpoints override them in `@theme` (`--breakpoint-*`), set by
  `design-system-kit`.
- Mobile-first: unprefixed classes come from the smallest frame; `md:` and `lg:` add the changes
  the larger frames show.
- Components that sit in slots of different widths: `@container` on the slot and `@md:` variants
  on the component.
- Touch-first screens: `pointer-coarse:` can raise hit areas to 44 px without changing the
  desktop look.

## 9. RTL

Logical utilities only (table: [react-components i18n-rtl §8](../../react-components/references/i18n-rtl.md)).
Design-specific cases:

- Directional icon: `<ChevronRight className="rtl:-scale-x-100" />` (a mirror, not `rotate-180`, which turns asymmetric glyphs upside down).
- Slide-in panel: `ltr:-translate-x-full rtl:translate-x-full`.
- Gradient along the inline axis: `bg-linear-to-r rtl:bg-linear-to-l`.
- Always-LTR value: `<bdi dir="ltr">{iban}</bdi>`.
- Check in the Arabic locale; `dir` comes from the shared `dir` prop through `DirectionProvider`.

## 10. Assets with Vite

- Files go in the asset folder `design-system-kit` records (Laravel's documented default is
  `resources/images/`), with intent names.
- Import them so Vite fingerprints them, and give dimensions:

```tsx
import emptyInvoicesUrl from '@/../images/invoices/empty-invoices.svg';

<img src={emptyInvoicesUrl} width={240} height={160} alt="" />
```

- Icons come from the kit icon set, never from a copied SVG in a page. Illustrations stay `img`
  files (the vendor rule forbids inlining them), except path-level motion (`figma-implement-motion`).
- Fonts: the `fonts` option of `laravel-vite-plugin`, owned by `design-system-kit`
  ([assets-and-bundles](../../react-performance/references/assets-and-bundles.md)).

## 11. Motion

Simple transitions: Tailwind `transition`, `duration-*`, and easing tokens, wrapped in
`motion-safe:`. Keyframes: an `--animate-*` token in `@theme`. Animate only `transform` and
`opacity` (performance-ux): vendor snippets may animate `width`, `height`, `top`, or `left`, so
rewrite those as `translate`/`scale` or flag them. A motion library (e.g. `motion`) is a new
dependency and needs owner approval; until then, adapt the vendor's CSS snippet.

## 12. Verification loop and residue checks

1. Start the dev command (e.g. `composer run dev`); get the URL with Boost's `get-absolute-url`.
2. Open the page with the session's browser tool at the frame's viewport, locale, and theme; take a
   full-page screenshot; read console errors with Boost's `browser-logs`.
3. Signed-in pages: render through a Pest browser test instead of typing credentials:

```php
it('renders the invoices index like the design', function () {
    $this->actingAs(User::factory()->create());
    Invoice::factory()->count(6)->create(); // the frame shows six rows

    visit(route('invoices.index'))
        ->withLocale('ar')
        ->resize(1440, 1024)
        ->assertNoSmoke()
        ->screenshot(fullPage: true, filename: 'invoices-index-1440-rtl');
});
```

   Screenshots land in `tests/Browser/Screenshots` (git-ignored). Keep the test only for a
   critical journey ([browser-tests](../../laravel-pest-testing/references/browser-tests.md)).
4. Compare with the Figma screenshot per the core [visual-verification](visual-verification.md).
5. Residue: `npm run check` (arbitrary colors, physical utilities, literal copy), then the core
   residue scan (in `components/ui/` it runs only the raw-color and Figma checks). Colors in JS
   config count too: the Inertia progress bar takes `color: 'var(--primary)'`, a variable that
   exists at runtime (`--primary` on `:root`, not an `@theme inline` name).
