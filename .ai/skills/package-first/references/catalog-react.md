# Vetted catalog: React + TypeScript on Inertia

Contents: Legend · 1 Built in: do not add · 2 Catalog by concern (UI foundation ·
data display · interaction · forms · state · i18n · testing) · 3 Overlaps resolved ·
4 Rejected

Pre-vetted for React 19, Inertia v3, Tailwind CSS 4, and shadcn: propose a pick by name with
one line of why once its "Needed when…" trigger holds. No registry checks. **Baseline** = a
[baseline-inertia-react.md](../../feature-workflow/references/setup-inertia-react.md) item
(proposed by an owner proposal). **Early** = usually needed in the first features. *When needed*
= only on the trigger. `dev` = dev dependency. Last column: ✅ supports React 19, then the
approximate gzip size; ⚠️ see Notes. **Compiler:** libraries that mutate stable objects make
the React Compiler skip the component; the rows say which.

## 1. Built in (Inertia / React 19 / browser / tooling): do NOT add a package

| Need | Use | Don't add |
| --- | --- | --- |
| Page data, navigation, prefetch | Inertia router, `Link` prefetch, deferred / optional / merge / once props, infinite scroll, polling, instant visits | `react-router`, SWR / TanStack Query for page data |
| Forms + validation | Inertia `useForm` / Form component. Server rules are the single source. Precognition only if the project's ADR chose it | Formik; react-hook-form / zod for normal forms |
| Non-page requests, optimistic UI | Inertia `useHttp` (+ `optimistic()`), React 19 `useOptimistic`, `useActionState`, `useTransition` | `axios` (removed in Inertia v3), fetch wrappers |
| Typed URLs | Wayfinder (`@/actions`, `@/routes`) | `ziggy-js`, hard-coded URLs |
| Memoization | React Compiler when enabled (memo policy: [react-compiler](../../react-components/references/react-compiler.md)) | memo helper libraries |
| Date / number / currency display, plurals | `Intl.DateTimeFormat` (Hijri: `calendar: 'islamic-umalqura'`), `Intl.NumberFormat` (currency, `numberingSystem`), `Intl.RelativeTimeFormat`, `Intl.PluralRules`, `Intl.ListFormat` | `moment`, `numeral`, a date library just for display |
| Simple animation | CSS / Tailwind transitions, `@starting-style`, View Transitions API | `motion` for fades and hovers |
| Utilities | `structuredClone`, `Object.groupBy`, `toSorted`, `Set` methods, `crypto.randomUUID()`, `URLSearchParams`, `AbortController` | `lodash`, `uuid`, `qs` |
| Fonts | `laravel-vite-plugin/fonts` (`bunny`, `google`, `fontsource`, `local`) | manual `@fontsource/*` imports, a font `link` tag to Google |
| Code splitting | `React.lazy` + dynamic `import()`; per-page chunks from the Inertia Vite plugin | loadable-component libraries |
| Lint / format / unit tests | The project's configured toolchain (e.g. vite-plus `vp check` / `vp test`) | a second linter, formatter or runner |

## 2. Catalog by concern

### UI foundation

| Concern | Package (latest) | Needed when… | Notes / avoid | React 19 · gz |
| --- | --- | --- | --- | --- |
| Component system | **Baseline** shadcn/ui (`shadcn` CLI 4.23, a dev tool, not a runtime dep) | The first UI component | Set `rtl: true` in `components.json` **before** adding components; new styles (e.g. `base-nova`, `radix-nova`) get automatic logical classes. Existing components → `shadcn migrate rtl`; fix Calendar, Pagination and Sidebar by hand | n/a |
| Primitives | **Baseline** the shadcn base chosen at init: `@base-ui/react` 1.9 (the `shadcn init` default since 2026-07) **or** `radix-ui` 1.8 (`-b radix`) | Comes with shadcn init | New project → the shadcn default. Existing Radix project → keep Radix (shadcn: "Radix is not being deprecated"). Record the choice in an ADR and never mix bases. Portaled content needs `dir` | ✅ · full entry: Base UI 162.5 kB, Radix 72.6 kB; both tree-shake per component |
| Variants | **Baseline** `class-variance-authority` 0.7.1 | Comes with shadcn init | Typed `variant` / `size` props: one component, many looks. Stable "done" library | ✅ · 0.6 kB |
| Class merging | **Baseline** `cn` 0.5 (shadcn, 2026-09) | New shadcn init, or `shadcn migrate cn` | Drop-in for `twMerge(clsx(…))`; `lib/utils.ts` re-exports `cn`, so call sites don't change. Pre-1.0: `--save-exact`. Older projects keep `clsx` + `tailwind-merge` until they migrate | ✅ · 10.5 kB |
| Animation CSS | **Baseline** `tw-animate-css` 1.4 | Comes with shadcn init | shadcn enter/exit keyframes | CSS only |
| Icons | **Baseline** `lucide-react` 1.70 | Comes with shadcn init | The only icon set. Import named icons (tree-shaken). Directional icons mirror in RTL (`rtl:-scale-x-100`). A design with another or a custom set: `design-system-kit` (switching sets is an ADR) | ✅ · < 1 kB per icon |
| Toasts | **Baseline** the registry's own toast component | The first flash or async feedback | Base UI registry: `shadcn add toast` (Base UI Toast). Radix registry: its Sonner component (`sonner` 2.0, `dir="rtl"`). Add `sonner` only if the registry has no toast | ✅ · sonner 9.2 kB |
| OTP input | *When needed* `input-otp` 1.5 | One-time-code login or confirmation is specified | Used by shadcn InputOTP | ✅ · 3.9 kB |
| Command palette | *When needed* `cmdk` 1.1 | Keyboard search across many actions or records | Used by shadcn Command. Last release 2025-03 (stable) | ✅ · 16.3 kB |
| Carousel | *When needed* `embla-carousel-react` 8.6 | A swipeable carousel is specified | `direction: 'rtl'` in RTL. v9 is RC | ✅ · 7.1 kB |
| Drawer / bottom sheet | *When needed* the registry's Sheet or Drawer | Side panels or mobile sheets | ⚠️ The Radix registry's Drawer uses `vaul` 1.1.2, whose README says **unmaintained**. Prefer Sheet; use vaul only for drag-to-dismiss, pinned and isolated in one component | ✅ · vaul 18.1 kB |
| Error boundary | *When needed* `react-error-boundary` 6.1 | A widget can fail independently of its page | Page-level errors → Inertia error pages | ✅ · 1 kB |
| Component workbench | *When needed* `storybook` 10.6 + `@storybook/react-vite` (`dev`) | The kit is shared by ≥ 2 apps or published as a package, designers or QA review components outside the app, or the owner wants component-level visual regression | Not Early: the default is the kit preview page from `design-system-kit` plus component tests. Figma's parser-based Storybook integration for Code Connect no longer gets updates, so Storybook adds nothing there. Stories must mock Inertia (`usePage`, `Link`, router) beyond primitives. Lists `vite-plus` as an optional peer | ✅ · dev only |
| Code Connect CLI | *When needed* `@figma/code-connect` 2.1 (`dev`) | Code Connect template files are committed (Organization or Enterprise Figma plan, published library, one test mapping succeeded) | Without that plan, never install it: the component map in `docs/design-system.md` is the mapping. Parserless `.figma.ts` templates only. `FIGMA_ACCESS_TOKEN` lives in the CI secret store. Setup: `design-system-kit` stack file. Simple mappings through the Figma MCP need no package | n/a · dev only |
| Design-token build | *When needed* `style-dictionary` 5.8 (`dev`) | Tokens feed ≥ 2 platforms (web plus mobile, email, PDF), or the designer ships W3C DTCG exports every release | Default: theme CSS mapped by hand through `docs/design-system.md`. Reads DTCG 2025.10 and generates the theme's token section, marked generated | n/a · dev only |

### Data display

| Concern | Package (latest) | Needed when… | Notes / avoid | React 19 · gz |
| --- | --- | --- | --- | --- |
| Data tables | *When needed* `@tanstack/react-table` 9.3 | A table needs ≥ 2 of: column sorting, column visibility, row selection, pinning or resizing, or ≥ 2 tables share that behavior | A server-paginated list with fixed columns → a plain table. **v9 works with the React Compiler** (`useTable`); v8's `useReactTable` needs `'use no memo'`. Use `Subscribe` in nested cells | ✅ · 30.9 kB |
| Virtualized lists | *When needed* `@tanstack/react-virtual` 3.14 | More than about 200 rows rendered at once (the `performance-ux` threshold) and pagination isn't acceptable | The compiler skips components that call `useVirtualizer`, so keep that component small | ✅ · 10.1 kB |
| Charts | *When needed* `recharts` 3.10 (shadcn Chart uses v3) | A dashboard needs ≥ 2 chart types or interactive tooltips | Heavy, so lazy-load it. RTL: `XAxis reversed`, `YAxis orientation="right"`. One sparkline → inline SVG | ✅ · 146.4 kB |

### Interaction

| Concern | Package (latest) | Needed when… | Notes / avoid | React 19 · gz |
| --- | --- | --- | --- | --- |
| Motion | *When needed* `motion` 14.10 | Gestures, layout or shared-element transitions, exit animations, or drag that CSS can't do | Always `m` + `LazyMotion strict` (~5 kB initial; `domAnimation` +24 kB, `domMax` +38 kB). Respect reduced motion | ✅ · 59.6 kB full |
| Drag and drop | *When needed* `@dnd-kit/react` 0.5 | Sortable lists or kanban are specified | ⚠️ Pre-1.0: `--save-exact`; read the changelog on bumps | ✅ · 32.4 kB |

### Forms and input

| Concern | Package (latest) | Needed when… | Notes / avoid | React 19 · gz |
| --- | --- | --- | --- | --- |
| Date logic | *When needed* `date-fns` 4.4 + `@date-fns/tz` 1.5 | Date math, parsing or time zones on the client | **The only date library** (DayPicker already depends on it). Locales `ar`, `ar-SA`, `ar-EG`, `ar-DZ`, `ar-MA`, `ar-TN`. Display → `Intl` | ✅ · 17.1 kB full, tree-shakable |
| Date picker | *When needed* `@daypicker/react` 10.0 (= `react-day-picker` 10; shadcn Calendar) | A date or range input is specified | Hijri (Umm al-Qura) add-on `@daypicker/hijri` 10.0 ⚠️ young: spike first | ✅ · 19.3 kB (+30 kB Hijri) |
| Phone formatting | *When needed* `libphonenumber-js` 1.13 | As-you-type phone formatting is specified | Server validation is the source of truth. Use the `min` metadata build | n/a · 44.4 kB full |
| Amount masks | *When needed* `react-number-format` 5.4 | Amount inputs need live separators | Display → `Intl.NumberFormat` | ✅ · 6.4 kB |
| Client schemas | *When needed* `zod` 4.6 | Validating non-Inertia JSON, URL or storage data, or client-only wizards | Not for normal forms. Prefer `zod/mini` | ✅ · 86.8 kB full classic API |
| Complex client forms | *When needed* `react-hook-form` 7.91 | Large client-only dynamic forms that Inertia form helpers can't handle well | Compiler: `watch()` is flagged; use `useWatch()`. v8 is beta | ✅ · 15.7 kB |

### State, data and realtime

| Concern | Package (latest) | Needed when… | Notes / avoid | React 19 · gz |
| --- | --- | --- | --- | --- |
| Shared client state | *When needed* `zustand` 5.1 | Every box of the `frontend-architecture` store checklist is ticked (client-only, not URL-worthy, ≥ 3 distant consumers, frequent updates, outlives remounts) | Server state stays in Inertia props | ✅ · 0.5 kB |
| Server cache outside Inertia | *When needed* `@tanstack/react-query` 5.107 | Several components cache or poll non-Inertia JSON endpoints | Try `useHttp`, deferred props and polling first | ✅ · 13 kB |
| Realtime | *When needed* `@laravel/echo-react` 2.6 (+ `laravel-echo`) | The backend broadcasts (e.g. Reverb) | Inertia polling suits low-frequency updates | ✅ · 9 kB |

### i18n

| Concern | Package (latest) | Needed when… | Notes / avoid | React 19 · gz |
| --- | --- | --- | --- | --- |
| UI translations | **Baseline** `i18next` 27 + `react-i18next` 18 | Any UI locale beyond one language | Resources arrive as an Inertia once prop and the instance is built per app render. Design, conventions and fallback: [react-components i18n-rtl](../../react-components/references/i18n-rtl.md). Use i18next syntax (`{{name}}`, `_one`/`_few` plural suffixes) | ✅ · 14.9 + 10.2 kB |

### Testing (`dev`)

| Concern | Package (latest) | Needed when… | Notes / avoid | React 19 |
| --- | --- | --- | --- | --- |
| Component tests | **Baseline** `@testing-library/react` 16.3 + `@testing-library/user-event` 14.6 | The first component with behavior | Setup: `react-testing` skill | ✅ |
| Network mocking | *When needed* `msw` 3.0 | Code calls non-Inertia endpoints | Inertia pages → backend feature tests | n/a |
| E2E / a11y | see `catalog-general.md` | — | — | — |

## 3. Overlaps resolved (one per concern)

Enforced monthly by `scripts/overlap-inertia-react.json` + `scripts/check-overlap.mjs`.

| Concern | Pick | Not | Why |
| --- | --- | --- | --- |
| Primitives | the shadcn base chosen at init | a second base (`@base-ui/react` + `radix-ui`, React Aria, Headless UI) | One composition model (`render` vs `asChild`) per codebase |
| Toast | the registry's toast | `react-hot-toast`, `react-toastify`, a second toast | Matches the primitives base |
| Class merging | `cn` (or `clsx` + `tailwind-merge` before migrating) | `classnames` | shadcn standard |
| Variants | `class-variance-authority` | `tailwind-variants` | shadcn standard, 0.6 kB |
| Dates | `date-fns` v4 + `Intl` | `dayjs`, `luxon`, `moment`, Temporal polyfill | Already pulled in by DayPicker. Temporal isn't Baseline (no stable Safari) |
| Charts | `recharts` v3 | `@nivo/*`, `@visx/*`, ECharts | shadcn Chart is built on it |
| Drag and drop | `@dnd-kit/react` | `@dnd-kit/core` (legacy), pragmatic-drag-and-drop | Maintained line, React 19 peer, a11y built in |
| Animation | `motion` | `framer-motion` direct (renamed), `react-spring` | `m` + `LazyMotion` keeps it small |
| i18n | `i18next` + `react-i18next` | `laravel-react-i18n` (stale), `use-intl` | Ecosystem size; Intl-based plurals (Arabic's six forms) |
| URL state | Inertia visits with query params | `nuqs` | Inertia owns navigation |
| Component workbench | the kit preview page; `storybook` once triggered | `@ladle/react`, React Cosmos, Histoire | No dependency by default; Storybook has the largest ecosystem and a vite-plus peer |
| Design-token build | `style-dictionary` | `@terrazzo/cli`, Theo | DTCG support and ecosystem size; one tool per project |
| Code Connect format | template files (`.figma.ts`) | parser-based `.figma.tsx` with `figma.connect()` | The package README says parsers no longer receive updates |

## 4. Rejected or superseded (don't propose without new evidence)

| Package | Reason | Use |
| --- | --- | --- |
| `axios` | Inertia v3 removed it | Inertia client, `useHttp` |
| `react-router`, `@tanstack/react-router` | Inertia owns routing | Inertia + Wayfinder |
| `lodash` | Native equivalents; weight | native or a purpose-named `lib` module |
| `redux`, `@reduxjs/toolkit`, `jotai`, `recoil` | Overlap with Inertia props + zustand | Inertia props, `zustand` |
| `formik` | Overlaps Inertia forms | Inertia form helpers |
| `react-icons`, `@heroicons/react` | Second icon set | `lucide-react` |
| `vaul` as a general dialog | Unmaintained (README) | registry Dialog / Sheet |
| `framer-motion` (direct) | Renamed to `motion` | `motion` |
| `temporal-polyfill`, `@js-temporal/polyfill` | Not Baseline yet; extra weight | `date-fns` + `Intl` |
| `@ladle/react` | Storybook covers the workbench triggers | kit preview page, then `storybook` |
