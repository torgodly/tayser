#!/usr/bin/env node
/**
 * Bundle budget gate for Vite builds. Kit-owned: run it in place from
 * `.ai/skills/react-performance/scripts/`, never copy or edit it in a project.
 * Override limits with env vars and record every override in `docs/quality.md`.
 * Zero dependencies, Node >= 18.
 *
 * Usage, after `vp build` / `vite build`:
 *   node .ai/skills/react-performance/scripts/check-bundle-budget.mjs [manifestPath]
 *
 * What is measured (gzip, level 9):
 *   entry JS     entry chunks + their static imports (the shared runtime)
 *   route JS     per page chunk: entry closure + page chunk + its static imports (first-visit JS)
 *   static chunk a non-entry chunk statically loaded by exactly ONE route (its page chunk, or a
 *                heavy import only that page uses). Chunks shared by 2+ routes print as
 *                `shared` (report-only): the route budget already covers shared code.
 *   lazy chunk   a chunk reachable only via dynamic import (React.lazy, import()) that is not a
 *                page. Cost = its static closure minus what the importing route already loaded.
 *   route CSS    entry CSS + CSS of every chunk in the route closure + web-font CSS
 *                (laravel-vite-plugin `fonts-manifest.json`, plus BUNDLE_EXTRA_CSS files)
 *
 * Env overrides (KB gzip unless noted):
 *   BUNDLE_MANIFEST=public/build/manifest.json   BUNDLE_PAGES_PATTERN=/pages/
 *   BUNDLE_EXTRA_CSS=assets/x.css,assets/y.css   (outDir-relative CSS loaded outside Vite entries)
 *   BUNDLE_EXCLUDE_PAGES=/pages/dev/   (comma-separated; dev-only pages such as the kit preview,
 *                and chunks only they load, are listed as excluded and never fail)
 *   BUDGET_ENTRY_JS_KB=170      measured baseline + allowance; lower it to baseline + headroom
 *   BUDGET_ROUTE_JS_KB=200      BUDGET_STATIC_CHUNK_KB=50      BUDGET_ROUTE_CSS_KB=50
 *   BUDGET_LAZY_CHUNK_KB=160    set to "report" to print lazy chunks without failing
 */
import { existsSync, readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { gzipSync } from 'node:zlib';

const env = process.env;
const manifestPath = resolve(process.argv[2] ?? env.BUNDLE_MANIFEST ?? 'public/build/manifest.json');
const pagesPattern = env.BUNDLE_PAGES_PATTERN ?? '/pages/';
const lazyReportOnly = env.BUDGET_LAZY_CHUNK_KB === 'report';
const budget = {
    entryJs: Number(env.BUDGET_ENTRY_JS_KB ?? 170),
    routeJs: Number(env.BUDGET_ROUTE_JS_KB ?? 200),
    staticChunk: Number(env.BUDGET_STATIC_CHUNK_KB ?? 50),
    lazyChunk: lazyReportOnly ? Infinity : Number(env.BUDGET_LAZY_CHUNK_KB ?? 160),
    routeCss: Number(env.BUDGET_ROUTE_CSS_KB ?? 50),
};
const out = (line) => process.stdout.write(`${line}\n`);

if (!existsSync(manifestPath)) {
    process.stderr.write(`Manifest not found: ${manifestPath}. Run the production build first.\n`);
    process.exit(1);
}

const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
const outDir = dirname(manifestPath).replace(/[\\/]\.vite$/, '');
const chunks = Object.entries(manifest);
const sizeCache = new Map();
const isJs = (file) => file.endsWith('.js') || file.endsWith('.mjs');
const isCss = (file) => file.endsWith('.css');
const labelOf = (key) => manifest[key].src ?? key;

/** Gzip size in KB of one emitted file (relative to outDir). */
function gzipKb(file) {
    if (!sizeCache.has(file)) {
        sizeCache.set(file, gzipSync(readFileSync(join(outDir, file)), { level: 9 }).length / 1024);
    }
    return sizeCache.get(file);
}

/** Manifest keys loaded statically from the given keys (the keys themselves included). */
function closure(keys, seen = new Set()) {
    for (const key of keys) {
        if (manifest[key] && !seen.has(key)) {
            seen.add(key);
            closure(manifest[key].imports ?? [], seen);
        }
    }
    return seen;
}

const jsFilesOf = (keys) => new Set([...keys].map((k) => manifest[k].file).filter(isJs));
const sumKb = (files) => [...files].reduce((total, file) => total + gzipKb(file), 0);
const cssFilesOf = (keys) => [...keys].flatMap((k) => [manifest[k].file, ...(manifest[k].css ?? [])]).filter(isCss);

/** Web-font and other global CSS that Vite entries do not reference. */
function globalCss() {
    const files = (env.BUNDLE_EXTRA_CSS ?? '').split(',').map((f) => f.trim()).filter(Boolean);
    const fontsManifest = join(outDir, 'fonts-manifest.json');
    if (existsSync(fontsManifest)) {
        const style = JSON.parse(readFileSync(fontsManifest, 'utf8')).style?.file;
        if (style) {
            files.push(style);
        }
    }
    return files.filter((file) => existsSync(join(outDir, file)));
}

const entryKeys = chunks.filter(([, c]) => c.isEntry).map(([key]) => key);
const entryClosure = closure(entryKeys);
const excludePatterns = (env.BUNDLE_EXCLUDE_PAGES ?? '').split(',').map((p) => p.trim()).filter(Boolean);
const isExcluded = (key) => excludePatterns.some((pattern) => labelOf(key).includes(pattern));
const allPageKeys = chunks.filter(([key, c]) => isJs(c.file) && !c.isEntry && labelOf(key).includes(pagesPattern)).map(([key]) => key);
const pageKeys = allPageKeys.filter((key) => !isExcluded(key));
const excludedClosure = closure(allPageKeys.filter(isExcluded));
const routes = (pageKeys.length > 0 ? pageKeys : [null]).map((page) => ({
    label: page ? labelOf(page) : '(entry only: no page chunks matched BUNDLE_PAGES_PATTERN)',
    keys: closure(page ? [...entryKeys, page] : entryKeys),
}));
const routeStatic = new Set(routes.flatMap((route) => [...route.keys]));
const extraCss = globalCss();
const rows = [];

rows.push(['entry JS', sumKb(jsFilesOf(entryClosure)), budget.entryJs, 'Move code out of the entry: lazy-load or split it.']);

for (const route of routes) {
    rows.push([`route JS  ${route.label}`, sumKb(jsFilesOf(route.keys)), budget.routeJs, 'Lazy-load heavy page code (React.lazy behind a skeleton).']);
    const css = new Set([...cssFilesOf(route.keys), ...extraCss]);
    rows.push([`route CSS ${route.label}`, sumKb(css), budget.routeCss, 'Trim fonts/weights or split page CSS.']);
}

for (const [key, chunk] of chunks) {
    // Entry-closure chunks belong to `entry JS`. Shared chunks are covered by every route's budget.
    if (!chunk.isEntry && isJs(chunk.file) && routeStatic.has(key) && !entryClosure.has(key)) {
        const routeCount = routes.filter((route) => route.keys.has(key)).length;
        const limit = routeCount === 1 ? budget.staticChunk : Infinity;
        const label = routeCount === 1 ? `static    ${labelOf(key)}` : `shared    ${labelOf(key)} (${routeCount} routes)`;
        rows.push([label, gzipKb(chunk.file), limit, 'Lazy-load heavy code instead of importing it statically.']);
    }
}

/** Files the route(s) importing this lazy chunk have already loaded. */
function loadedBefore(key) {
    const importers = chunks.filter(([, c]) => (c.dynamicImports ?? []).includes(key)).map(([k]) => k);
    const owning = routes.filter((route) => importers.some((importer) => route.keys.has(importer)));
    if (owning.length === 0) {
        return jsFilesOf(entryClosure);
    }
    const [first, ...rest] = owning.map((route) => jsFilesOf(route.keys));
    return new Set([...first].filter((file) => rest.every((files) => files.has(file))));
}

const dynamicTargets = new Set(chunks.flatMap(([, c]) => c.dynamicImports ?? []));
const importersOf = (key) => chunks.filter(([, c]) => (c.dynamicImports ?? []).includes(key)).map(([k]) => k);
const onlyExcluded = (key) => excludedClosure.has(key)
    || (importersOf(key).length > 0 && importersOf(key).every((importer) => excludedClosure.has(importer)));
for (const [key, chunk] of chunks) {
    // Lazy roots only: their statically imported helpers are counted inside their cost.
    if (isJs(chunk.file) && excludePatterns.length > 0 && onlyExcluded(key) && !routeStatic.has(key) && !entryClosure.has(key)) {
        rows.push([`excluded  ${labelOf(key)} (BUNDLE_EXCLUDE_PAGES)`, gzipKb(chunk.file), Infinity, '']);
    } else if (!chunk.isEntry && isJs(chunk.file) && !routeStatic.has(key) && (chunk.isDynamicEntry || dynamicTargets.has(key))) {
        const already = loadedBefore(key);
        const cost = sumKb([...jsFilesOf(closure([key]))].filter((file) => !already.has(file)));
        rows.push([`lazy      ${labelOf(key)}`, cost, budget.lazyChunk, 'Split the lazy chunk or load its parts on demand.']);
    }
}

const failures = rows.filter(([, kb, limit]) => kb > limit);
for (const [label, kb, limit] of rows) {
    const status = kb > limit ? 'FAIL' : 'ok  ';
    const shownLimit = Number.isFinite(limit) ? `${String(limit).padStart(4)} KB` : ' report';
    out(`${status}  ${kb.toFixed(1).padStart(7)} KB / ${shownLimit}  ${label}`);
}

if (failures.length > 0) {
    out(`\nBundle budget exceeded by ${failures.length} item(s):`);
    for (const [label, , , hint] of failures) {
        out(`  - ${label.replace(/\s+/g, ' ')}: ${hint}`);
    }
    out('Raise a limit only with a recorded reason in docs/quality.md.');
    process.exit(1);
}
out('\nBundle budget OK');
