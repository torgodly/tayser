# Budgets & measurement

Contents: [Budgets](#budgets) · [Core Web Vitals thresholds](#core-web-vitals-thresholds) ·
[Lab vs field](#lab-vs-field) ·
[Tool per question](#tool-per-question) · [LCP breakdown](#lcp-breakdown) · [INP phases](#inp-phases) ·
[Server budgets](#server-budgets-how-to-read-them) · [PR line](#pr-template-line)

## Budgets

These are kit defaults, measured per route on **mobile** with a production build. A project
changes a budget only by recording the new value and the reason in `docs/quality.md`.
The **gate** is the bundle-budget script (CI). The other budgets are checked as listed.

| Area | Budget | How it is checked |
|---|---|---|
| LCP (loading) | ≤ 2.5 s at p75 | Field RUM. Lab: DevTools, or optional Lighthouse on public pages |
| INP (responsiveness) | ≤ 200 ms at p75 | Field RUM. Lab: long tasks in DevTools |
| CLS (visual stability) | ≤ 0.1 at p75 | Field RUM. Lab: DevTools layout-shift markers |
| TTFB (diagnostic) | ≤ 0.8 s at p75 | Field RUM |
| Shared entry JS | Measured baseline + allowance. Start at 170 KB gzip and lower it once the baseline is known | Bundle-budget script `[enforce: bundle-budget script]` |
| Initial JS per route (entry + route chunk + their static imports) | ≤ 200 KB gzip | Bundle-budget script |
| Statically imported chunk used by one route | ≤ 50 KB gzip; bigger → lazy-load it. Chunks shared by 2+ routes are covered by the route budget. | Bundle-budget script |
| Lazy-only chunk (loaded on visibility or interaction) | ≤ ~160 KB gzip, or report-only | Bundle-budget script |
| Route CSS (entry + page CSS + web-font CSS) | ≤ 50 KB gzip | Bundle-budget script |
| Server time, reads (page or API) | p95 ≤ 300 ms | APM / request log |
| Server time, writes | p95 ≤ 500 ms; work > 1 s goes to a job ([thresholds](backend-performance.md#moving-slow-work-out-of-the-request)) | APM / request log |
| Queries per request | ≤ 15, and constant as rows grow (no N+1) | Query-count test; lazy-loading guard |
| Single query | ≤ 100 ms on production-like data | Slow-query log, `EXPLAIN` |
| Response payload (page props or JSON) | ≤ 100 KB uncompressed; lists paginated ([thresholds](forms-and-lists.md#lists--tables)) | Network panel; test |
| Client-side navigation | ≤ 1 s at p75; prefetched ≤ 100 ms | Custom navigation timing |
| Main-thread tasks during an interaction | None > 50 ms | DevTools Performance panel |

## Core Web Vitals thresholds

Evaluate at the **75th percentile** of page loads, **separately for
mobile and desktop**. A route passes only if all three Core Web Vitals are "good".

| Metric | Good | Needs improvement | Poor |
|---|---|---|---|
| LCP (Largest Contentful Paint) | ≤ 2.5 s | ≤ 4.0 s | > 4.0 s |
| INP (Interaction to Next Paint) | ≤ 200 ms | ≤ 500 ms | > 500 ms |
| CLS (Cumulative Layout Shift) | ≤ 0.1 | ≤ 0.25 | > 0.25 |
| TTFB (diagnostic, not a CWV) | ≤ 0.8 s | ≤ 1.8 s | > 1.8 s |
| FCP (diagnostic) | ≤ 1.8 s | ≤ 3.0 s | > 3.0 s |

The lab proxy for INP is **Total Blocking Time** (TBT). Keep it ≤ 200 ms in mobile lab runs.


## Lab vs field

| | Lab (synthetic) | Field (real users, RUM) |
|---|---|---|
| Answers | "Did this change regress?" and "Why is it slow?" | "Is the experience actually good?" |
| Tools | Bundle-budget script (gate), DevTools Performance panel, optional Lighthouse CI | `web-vitals` library → analytics; CrUX/PageSpeed Insights for public pages; APM |
| Strength | Reproducible, runs in CI, deep diagnostics | Real devices, networks, data, and interactions |
| Weakness | One device and network. Lab scores are noisy. INP needs real interactions. | Needs traffic; diagnostics need attribution data |

The bundle budget gates merges. Field data decides whether the Core Web Vitals budgets are met.
**Lighthouse CI is optional and report-only, on public pages only.** It needs built assets, a
seeded database, and a login script for private pages, and its scores vary from run to run.

**Lab protocol:** use a production build, emulate mobile with 4× CPU slowdown and a
"Slow 4G" or "Fast 4G" profile, and seed production-like volumes (thousands of rows, plus long
strings in every supported language for RTL and wrapping). Run 3–5 times and compare the median.

**Field protocol:**
- Report LCP, INP, CLS, FCP, and TTFB with the route or page name, device class, and
  **attribution** (the LCP element, and the slow interaction with its phase).
- Aggregate at **p75 per route per device class**. Send with `navigator.sendBeacon`. Never send personal data.
- **SPA caveat:** LCP and CLS cover the hard page load only. Measure client-side navigations
  with your own timing (navigation start → page rendered) against the navigation budget.
  INP covers the whole page lifetime.

## Tool per question

| Question | Tool |
|---|---|
| Is the real-user experience good, and on which routes? | RUM (`web-vitals` → analytics), CrUX / PageSpeed Insights for public URLs |
| Why is LCP slow on this page? | DevTools Performance panel (LCP element and phases) |
| Why is this click or keypress slow (INP)? | DevTools Performance panel (interactions track, long tasks), RUM attribution |
| What moves on the page (CLS)? | DevTools Performance panel layout-shift markers |
| What's in the bundle, and what made it grow? | The bundler's analyzer, plus the bundle-budget script |
| Which component re-renders, and why? | The framework's profiler (e.g. React DevTools Profiler) |
| Which queries does this request run? | Dev query log or debug toolbar; query-count assertions in tests |
| Which endpoints are slow in production? | APM or request-duration logs at p95 |
| Is the network the problem? | DevTools Network panel: waterfall, request count, payload sizes, cache hits |
| Is the database the problem? | `EXPLAIN` / query plan on production-like data; slow-query log |

## LCP breakdown

From web.dev:

| Subpart | Target share of LCP | Typical fixes |
|---|---|---|
| TTFB | ~40% | Server caching, fewer queries, CDN, SSR without slow data |
| Resource load delay | < 10% | Make the LCP image discoverable in the HTML, use `fetchpriority="high"` or preload, never lazy-load it |
| Resource load duration | ~40% | Smaller, responsive images in modern formats; CDN |
| Element render delay | < 10% | Less render-blocking JS/CSS, no client-only hero, fonts that don't block text |

## INP phases

From web.dev:

| Phase | Cause | Fix |
|---|---|---|
| Input delay | Main thread busy (long tasks, hydration, third-party scripts) | Split long tasks (> 50 ms) and yield. Defer third-party code. |
| Processing | Heavy event handlers, big synchronous re-renders | Update the UI first and defer the rest. Mark non-urgent updates low priority. Use a worker for heavy compute. |
| Presentation delay | Large DOM, layout thrashing, expensive style recalculation | Smaller DOM, virtualization or `content-visibility`, no read-after-write layout in loops |

Yield helper from web.dev. `scheduler.yield()` works in Chrome and Edge 129+ and Firefox 142+;
other browsers use the fallback.

```js
function yieldToMain() {
    if (globalThis.scheduler?.yield) {
        return scheduler.yield();
    }
    return new Promise((resolve) => setTimeout(resolve, 0));
}
```

## Server budgets: how to read them

- Measure **server time** (request received → response sent) at p95 per route, separately from network time.
- Count **queries per request** in tests: run the endpoint with 2 rows, then with 20. The counts
  must be equal. Also assert an absolute ceiling on hot endpoints.
- In every environment, log requests whose total query time passes a threshold (e.g. 500 ms
  cumulative) and slow requests (e.g. > 1 s).

## PR template line

```
Perf: <route/feature> — before → after (metric, tool, conditions). Budgets: pass | override (reason, docs/quality.md).
```
