# Measuring React + Inertia performance

Contents: [Profiler](#react-devtools-profiler-re-renders) · [Performance panel + React tracks](#chrome-devtools-performance-panel--react-performance-tracks-react-192) ·
[Field Web Vitals](#field-web-vitals-web-vitals) · [Inertia navigation timing](#inertia-navigation-timing-client-side-navigations) ·
[Compiler diagnostics](#compiler-diagnostics-which-components-were-skipped) · [Bundle](#bundle) ·
[Lighthouse (optional)](#lighthouse-ci-optional-report-only)

Measure first, per [performance-ux Procedure B](../../performance-ux/SKILL.md#procedure-b-something-is-slow-measure-first).
Profile **production builds** for real numbers. Use **development builds** only for
"why did this re-render?" questions.

## React DevTools Profiler (re-renders)

1. Settings → General → **Highlight updates when components render**. Interact and watch for
   flashes in components that shouldn't change.
2. Settings → Profiler → **Record why each component rendered while profiling**.
3. Profiler → Record → perform the slow interaction → Stop. Read the flame graph (render cost per
   commit) and the "Why did this render?" panel.
4. Typical findings: state placed too high, context value changing every render, a component that
   isn't compiled (no "Memo ✨" badge), or a list without stable keys.

Programmatic, for a benchmark you want to keep:

```tsx
<Profiler id="OrdersTable" onRender={(id, phase, actualDuration) => {
    if (actualDuration > 16) console.warn(`[perf] ${id} ${phase} ${actualDuration.toFixed(1)}ms`);
}}>
    <OrdersTable orders={orders} />
</Profiler>
```

Profiling is disabled in production React builds. Use it in development, or in a profiling build when you really need production timings.

## Chrome DevTools Performance panel + React Performance Tracks (React 19.2)

- Record the interaction with **CPU 4× slowdown**. React 19.2 adds two custom tracks:
  - **Scheduler**: what React works on at each priority (blocking vs transition), and when it waits for paint.
  - **Components**: which component subtree renders or runs effects ("Mount", "Blocked").
- Long tasks (red corner, > 50 ms) during an interaction feed INP. Expand them to find the handler or component.
- The **Interactions** track shows each interaction's input delay, processing, and presentation delay.
- Use the **LCP** marker and the "LCP by phase" insight to find which subpart dominates.

## Field Web Vitals (`web-vitals`)

`web-vitals` is a dependency. If it isn't installed, propose it through
[package-first](../../package-first/SKILL.md) or an owner proposal, and don't hand-roll a replacement.

```ts
// resources/js/lib/web-vitals.ts — import once from app.tsx, after createInertiaApp
import { onCLS, onFCP, onINP, onLCP, onTTFB, type MetricWithAttribution } from 'web-vitals/attribution';
import { router } from '@inertiajs/react';

let currentComponent = 'unknown';
router.on('navigate', (event) => {
    currentComponent = event.detail.page.component;
});

/** Diagnostic selectors and phases only; never user data. */
function diagnosticsOf(metric: MetricWithAttribution): Record<string, unknown> {
    switch (metric.name) {
        case 'LCP':
            return { target: metric.attribution.target, renderDelay: metric.attribution.elementRenderDelay };
        case 'INP': {
            const { interactionTarget, inputDelay, processingDuration, presentationDelay } = metric.attribution;
            return { target: interactionTarget, inputDelay, processingDuration, presentationDelay };
        }
        case 'CLS':
            return { target: metric.attribution.largestShiftTarget };
        default:
            return {};
    }
}

function send(metric: MetricWithAttribution): void {
    const body = JSON.stringify({
        name: metric.name,
        value: metric.value,
        rating: metric.rating,
        id: metric.id,
        page: currentComponent,
        navigationType: metric.navigationType,
        ...diagnosticsOf(metric),
    });
    navigator.sendBeacon('/rum', body);
}

onCLS(send);
onINP(send);
onLCP(send);
onFCP(send);
onTTFB(send);
```

- The `/rum` endpoint is rate-limited, excluded from CSRF (beacons can't send headers), and stores
  or forwards aggregates. A RUM vendor works as well.
- Aggregate at **p75 per page component per device class**. Don't use `reportAllChanges` in production.
- LCP, CLS, FCP, and TTFB describe the **hard** load only. INP covers the whole session,
  including after Inertia navigations. The `{ reportSoftNavs: true }` option (v6) also reports
  per soft navigation on Chromium browsers that support the Soft Navigations API. Group those
  reports by `metric.navigationURL`. Keep the Inertia timing below either way: it works in every browser.
- Checked against `web-vitals` 6.2.3 types (same callback API as v5; v6 adds the
  `'soft-navigation'` navigation type).

## Inertia navigation timing (client-side navigations)

Hard-load Web Vitals miss Inertia visits, so measure them against the "client navigation ≤ 1 s,
prefetched ≤ 100 ms" budget:

```ts
let navigationStartedAt: number | null = null;

router.on('start', (event) => {
    const { visit } = event.detail;
    const isPageNavigation = visit.method === 'get' && !visit.async && !visit.prefetch && visit.only.length === 0;
    navigationStartedAt = isPageNavigation ? performance.now() : null;
});

router.on('navigate', (event) => {
    if (event.detail.type !== 'visit' || navigationStartedAt === null) {
        return;
    }
    const startedAt = navigationStartedAt;
    navigationStartedAt = null;
    requestAnimationFrame(() => report('inertia-navigation', {
        page: event.detail.page.component,
        cached: Boolean(event.detail.cached),
        duration: Math.round(performance.now() - startedAt),
    }));
});

router.on('finish', (event) => {
    if (event.detail.visit.cancelled || event.detail.visit.interrupted) {
        navigationStartedAt = null;
    }
});
```

`report` stands for your RUM sender (e.g. the `send` above). With instant visits, the measured
time is the swap to the placeholder page, which is what the user perceives.

## Compiler diagnostics (which components were skipped?)

`reactCompilerPreset()` passes options to `babel-plugin-react-compiler`. A temporary logger lists
skipped or failed functions during `vp build`:

```ts
babel({
    presets: [reactCompilerPreset({
        logger: {
            logEvent(filename, event) {
                if (event.kind === 'CompileError' || event.kind === 'CompileSkip') {
                    console.warn(`[react-compiler] ${event.kind} ${filename}`, event.fnLoc?.start ?? '');
                }
            },
        },
    })],
}),
```

Event kinds: `CompileSuccess`, `CompileError`, `CompileSkip`, `CompileDiagnostic`. Use the logger locally and remove it
afterwards. Don't commit a config change without the owner's approval.

## Bundle

The gate is `vp build && node .ai/skills/react-performance/scripts/check-bundle-budget.mjs`. Rows and
limits are in [assets-and-bundles.md](assets-and-bundles.md#bundle-budget-gate). Use an analyzer
to see why something grew ([finding what grew](assets-and-bundles.md#finding-what-grew)).

## Lighthouse CI (optional, report-only)

Not a gate and not required. Only if the owner approves `@lhci/cli`: a report-only CI step on a
few public pages, `filesystem` upload target, read as trends next to RUM data.
