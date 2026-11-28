# Bundles, heavy components, images, fonts, SSR (React + Vite 8 / Rolldown)

Contents: [Lazy-loading heavy components](#lazy-loading-heavy-components) ·
[Bundle budget gate](#bundle-budget-gate) · [Finding what grew](#finding-what-grew) ·
[Common bloat](#common-bloat-and-fixes) · [Images](#images) · [Fonts](#fonts-laravel-vite-plugin-fonts-option--fonts-blade-directive) ·
[SSR](#ssr-when-enabled)

## Lazy-loading heavy components

Lazy-load a component when first paint doesn't need it **and** it pulls in a heavy dependency:
charts, rich-text or code editors, maps, PDF or file viewers, date pickers with locale data,
emoji pickers, markdown renderers.

```tsx
import { lazy, Suspense } from 'react';

// Named export → map it to `default` for React.lazy
const RevenueChart = lazy(() =>
    import('@/features/reports/components/revenue-chart').then((module) => ({ default: module.RevenueChart })),
);

export function RevenuePanel({ series }: { series: Series[] }) {
    return (
        <WhenVisible data="series" fallback={<ChartSkeleton />}>
            <Suspense fallback={<ChartSkeleton />}>
                <RevenueChart series={series} />
            </Suspense>
        </WhenVisible>
    );
}
```

- Use **one skeleton** (same size as the chart) for both the data wait and the code wait.
- For interaction-only UI (a modal with an editor), start the import on intent so the chunk is
  warm by the time the user clicks:
  `onPointerEnter={() => void import('@/features/notes/components/rich-editor')}`.
- Lazy-load at the boundary of a heavy dependency, not every component. Each lazy boundary is an
  extra request and a loading state.
- Under SSR, `lazy` + `Suspense` render the fallback or stream on the server. Client-only widgets
  (they touch `window`) go inside `<WhenMounted fallback={<ChartSkeleton />}>` from `@inertiajs/react`.

## Bundle budget gate

Run it in place after every production build. Never copy the kit script into the project.

```bash
vp build && node .ai/skills/react-performance/scripts/check-bundle-budget.mjs
```

The script reads `public/build/manifest.json` (or `dist/.vite/manifest.json`) and checks gzip
sizes against the [budget table](../../performance-ux/references/budgets-and-measurement.md#budgets):

| Row | Default limit | What it means |
|---|---|---|
| `entry JS` | 170 KB | Shared runtime. Lower it to the measured baseline + ~20 KB once known. |
| `route JS` | 200 KB | First-visit JS for each page: entry + page chunk + their static imports |
| `route CSS` | 50 KB | Entry CSS + the page's CSS + web-font CSS (`fonts-manifest.json`) |
| `static` | 50 KB | A chunk only **one** route loads statically (its page chunk, or a heavy import only that page uses). Over the limit → lazy-load it. |
| `shared` | report-only | A static chunk used by 2+ routes (e.g. UI primitives). Each route's `route JS` budget already covers it. |
| `lazy` | 160 KB | A dynamic-only chunk (React.lazy, `import()`): its closure minus what the route already loaded. Set `BUDGET_LAZY_CHUNK_KB=report` to report only. |

Override limits with `BUDGET_*` env vars in the CI step, and record each override with its reason
in `docs/quality.md`. Other env vars are listed in the script header. Exit code 1 fails CI, and
each failure prints the fix to apply.

## Finding what grew

- **Vite DevTools** (`@vitejs/devtools`, needs Vite 8.3+, pre-1.0):
  `devtools: { apply: 'build', build: { withApp: true } }` in the Vite config. Its Rolldown panels
  show chunks, module graphs, a treemap, duplicated packages, and comparisons between builds.
- **`vite-bundle-analyzer`**: `analyzer({ analyzerMode: 'static', defaultSizes: 'gzip' })`.
  Rolldown support is marked experimental.
- Both are new dev dependencies, so propose them through [package-first](../../package-first/SKILL.md).
  Agents never add dependencies on their own. The budget script needs nothing.
- **Before proposing any dependency:** check its min+gzip size and whether it is tree-shakeable ESM,
  search `package.json` for an existing alternative, and confirm it won't land in the shared entry.

### Common bloat and fixes

| Bloat | Fix |
|---|---|
| Whole icon library | Named imports of individual icons (`import { Check } from '…'`) |
| Date library with all locales | Native `Intl.DateTimeFormat`/`Intl.RelativeTimeFormat`, or import only `ar` and `en` locales |
| `lodash` (CJS) | Native methods, or per-function ESM imports |
| Charting library in the entry | Lazy chart component (above) |
| Barrel files re-exporting everything from a folder | Import from the file directly when a barrel pulls side-effectful modules into the entry |
| Huge JSON (translations, country lists) imported into JS | Serve as an Inertia once prop or split per locale. Load only the active locale. |

**Don't:** hand-tune `manualChunks` (deprecated in Vite 8 in favor of Rolldown's `codeSplitting`;
the defaults plus route splitting are enough), or raise `chunkSizeWarningLimit` to silence warnings.

## Images

```tsx
// LCP / hero image: discoverable, prioritized, never lazy
<img src={hero.url} srcSet={hero.srcset} sizes="(min-width: 1024px) 50vw, 100vw"
     width={1200} height={630} fetchPriority="high" alt={hero.alt} />

// Everything below the fold
<img src={product.thumbUrl} width={160} height={160} loading="lazy" decoding="async" alt={product.name} />
```

- React 19 uses camelCase `fetchPriority`. For an LCP image referenced only from CSS or JS, call
  `preload(url, { as: 'image', fetchPriority: 'high' })` from `react-dom` during render.
- Server side, generate responsive conversions in a queued job (the media package from the
  catalog, e.g. spatie/laravel-medialibrary responsive images). Send `srcset` strings as props.
- Avatars: fixed-size conversions plus a CSS `aspect-ratio` box, with initials as an instant fallback.

## Fonts (laravel-vite-plugin `fonts` option + `@fonts` Blade directive)

The plugin downloads and self-hosts fonts at build time, emits `@font-face` with
`font-display: swap`, preloads WOFF2 files, and generates metric-matched fallbacks with fontaine
(`optimizedFallbacks: true` by default). Tune it like this:

```ts
laravel({
    fonts: [
        bunny('IBM Plex Sans Arabic', {        // example family; must contain Arabic glyphs for an Arabic-first product
            weights: [400, 500, 600],
            subsets: ['arabic', 'latin'],      // default is ['latin'] only
            preload: [{ weight: 400 }],        // default preloads every WOFF2 variant
        }),
    ],
}),
```

- Keep to ≤ 2 families and ≤ 4 preloaded files. Preloading every weight competes with the LCP image.
- Check script coverage. A Latin-only family (e.g. the starter kit's `Instrument Sans`) leaves
  Arabic text in a system fallback with different metrics. Pick a family that covers every script
  the product renders, and include each script in `subsets`.

## SSR (when enabled)

- SSR improves LCP and FCP on the first hard load. Client navigations don't use it.
- In dev, `@inertiajs/vite` renders SSR automatically. In production, build with
  `vp build && vp build --ssr` and run the SSR server.
- Avoid hydration mismatches (`Date.now()`, `Math.random()`, locale-dependent formatting without
  a fixed locale and time zone). Each mismatch re-renders the tree and risks layout shift.
- Client-only UI goes in `<WhenMounted fallback={<SameSizePlaceholder />}>`.
