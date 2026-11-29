/**
 * Browser smoke crawler: "no blank page, no 500, no console error".
 *
 * Signs in as each demo role, visits every GET page of that role's portal (discovered from the route list, the shell
 * navigation the server sends for the role, and links found on visited pages), then visits each portal's public
 * pages as a guest. It starts nothing itself: point SMOKE_BASE_URL at a running, freshly seeded app.
 *
 *   SMOKE_BASE_URL=http://127.0.0.1:8000 npm run test:smoke
 *
 * See docs/setup.md for the options. Exits 1 when any page fails.
 */
import { writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

import { demoPassword, signIn } from './lib/auth.mjs';
import { visit, watchPage } from './lib/checks.mjs';
import { ACCOUNTS } from './lib/accounts.mjs';
import { printReport } from './lib/report.mjs';
import {
    loadRoutes,
    portalRoutes,
    publicRoutes,
    routeFor,
} from './lib/routes.mjs';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');

const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const baseUrl = (process.env.SMOKE_BASE_URL ?? '').replace(/\/$/, '');

if (baseUrl === '') {
    console.error(
        'Set SMOKE_BASE_URL to the running app, e.g. http://127.0.0.1:8000',
    );
    process.exit(2);
}

const settings = {
    baseUrl,
    password: demoPassword(projectRoot),
    smsLog: resolve(
        projectRoot,
        process.env.SMOKE_SMS_LOG ?? 'storage/logs/sms.log',
    ),
};
const routes = loadRoutes(projectRoot);
const only = process.env.SMOKE_ROLES?.split(',').map((key) => key.trim());
const rows = [];

/**
 * Visits the start paths, then follows links to routes not seen yet, one sample per route, until none are left.
 * Paths that belong to no route of the scope are ignored.
 */
async function crawl(page, scope, label, startPaths) {
    const watcher = watchPage(page, baseUrl);
    const seen = new Set();
    const queue = [...startPaths];

    while (queue.length > 0) {
        const path = queue.shift();
        const route = routeFor(scope, path);

        if (route === null || seen.has(route.name)) {
            continue;
        }

        seen.add(route.name);
        const outcome = await visit(page, watcher, `${baseUrl}${path}`).catch(
            (error) => ({
                status: 0,
                kind: 'error',
                problems: [`visit failed: ${error.message.split('\n')[0]}`],
                links: [],
            }),
        );
        rows.push({ ...label, route: route.name, path, ...outcome });
        queue.push(...outcome.links);
    }

    for (const route of scope.filter(
        (candidate) => !seen.has(candidate.name),
    )) {
        rows.push({
            ...label,
            route: route.name,
            path: `/${route.uri}`,
            status: 0,
            kind: 'unreached',
            problems: [],
        });
    }
}

/** Every href in the shell props: the server's navigation registry filtered to what the role may open. */
async function navigationPaths(page) {
    return page.evaluate(() => {
        const data = JSON.parse(
            document.querySelector('script[data-page]')?.textContent ?? '{}',
        );
        const hrefs = [];
        const walk = (value) => {
            if (value !== null && typeof value === 'object') {
                Object.entries(value).forEach(([key, item]) =>
                    key === 'href' && typeof item === 'string'
                        ? hrefs.push(new URL(item, location.href).pathname)
                        : walk(item),
                );
            }
        };
        walk(data.props?.shell ?? null);

        return hrefs;
    });
}

async function crawlAccount(browser, account) {
    const context = await browser.newContext({ locale: 'ar' });
    const page = await context.newPage();
    const label = { portal: account.portal, role: account.key };

    try {
        await signIn(page, settings, account);
        await page.goto(`${baseUrl}/${account.portal}`, { waitUntil: 'load' });
        const scope = portalRoutes(routes, account.portal);
        const literal = scope
            .filter((route) => !route.hasParameters)
            .map((route) => `/${route.uri}`);
        await crawl(page, scope, label, [
            `/${account.portal}`,
            ...(await navigationPaths(page)),
            ...literal,
        ]);
    } catch (error) {
        rows.push({
            ...label,
            route: 'sign-in',
            path: `/${account.portal}/login`,
            status: 0,
            kind: 'error',
            problems: [`sign-in failed: ${error.message.split('\n')[0]}`],
        });
    } finally {
        await context.close();
    }
}

async function crawlPublic(browser, portal) {
    const context = await browser.newContext({ locale: 'ar' });
    const page = await context.newPage();
    const scope = publicRoutes(routes, portal);
    await crawl(
        page,
        scope,
        { portal, role: 'guest' },
        scope.map((route) => `/${route.uri}`),
    );
    await context.close();
}

const browser = await chromium.launch(
    process.env.SMOKE_CHROMIUM === undefined
        ? {}
        : { executablePath: process.env.SMOKE_CHROMIUM },
);

for (const account of ACCOUNTS.filter(
    (candidate) => only === undefined || only.includes(candidate.key),
)) {
    await crawlAccount(browser, account);
}

if (only === undefined || only.includes('guest')) {
    for (const portal of ['merchant', 'bank', 'admin']) {
        await crawlPublic(browser, portal);
    }
}

await browser.close();

if (process.env.SMOKE_REPORT !== undefined) {
    writeFileSync(process.env.SMOKE_REPORT, JSON.stringify(rows, null, 2));
}

process.exit(printReport(rows) ? 0 : 1);
