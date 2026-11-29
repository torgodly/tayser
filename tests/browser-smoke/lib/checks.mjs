/** Visible text that is an untranslated i18next key (`orders.empty_title`, `shell:search.label`). */
const RAW_KEY = /^(?:[a-z][a-z0-9_]*:)?[a-z][a-z0-9_]*(?:\.[a-z0-9_]+)+$/;

/** Hostnames and file names look like keys; they are not. */
const NOT_A_KEY = /\.(?:com|ly|org|net|io|sa|pdf|png|jpe?g|xlsx|csv)$/;

const SETTLE_MS = Number(process.env.SMOKE_SETTLE_MS ?? 4000);

/**
 * Records, for one page at a time, what the browser reports: console errors, uncaught exceptions and same-origin
 * responses with a 5xx status (the page itself, Inertia partial reloads, deferred props).
 */
export function watchPage(page, baseUrl) {
    const problems = [];
    const origin = new URL(baseUrl).origin;

    page.on('console', (message) => {
        if (message.type() === 'error') {
            problems.push(`console error: ${oneLine(message.text())}`);
        }
    });
    page.on('pageerror', (error) => {
        problems.push(`uncaught exception: ${oneLine(error.message)}`);
    });
    page.on('response', (response) => {
        if (response.status() >= 500 && response.url().startsWith(origin)) {
            problems.push(
                `HTTP ${response.status()} from ${new URL(response.url()).pathname}`,
            );
        }
    });

    return {
        take() {
            return problems.splice(0, problems.length);
        },
    };
}

function oneLine(text) {
    return text.replace(/\s+/g, ' ').trim().slice(0, 240);
}

/**
 * Opens one URL and returns `{ status, kind, problems, links }`. Non-HTML responses (downloads, JSON feeds) are only
 * checked for a status below 500; 403 and 404 mean the role may not open the page and are not failures.
 */
export async function visit(page, watcher, url) {
    watcher.take();
    const head = await page.context().request.get(url, { timeout: 30000 });
    const type = head.headers()['content-type'] ?? '';

    if (head.status() >= 500) {
        return result(head.status(), 'error', [`HTTP ${head.status()}`]);
    }

    if (!type.includes('text/html')) {
        return result(head.status(), 'file', []);
    }

    if (head.status() === 403 || head.status() === 404) {
        return result(head.status(), 'refused', []);
    }

    const response = await page.goto(url, {
        waitUntil: 'load',
        timeout: 30000,
    });
    await page
        .waitForLoadState('networkidle', { timeout: SETTLE_MS })
        .catch(() => undefined);
    const status = response?.status() ?? 0;
    const problems = [...(await inspect(page)), ...watcher.take()];

    if (status >= 500) {
        problems.unshift(`HTTP ${status}`);
    }

    return { ...result(status, 'page', problems), links: await links(page) };
}

function result(status, kind, problems) {
    return { status, kind, problems, links: [] };
}

/** A blank or missing main landmark, and raw translation keys in visible text or accessible attributes. */
async function inspect(page) {
    const found = await page.evaluate(() => {
        const main = document.querySelector('main, [role="main"]');
        const texts = [];
        const walker = document.createTreeWalker(
            document.body,
            NodeFilter.SHOW_TEXT,
        );

        for (let node = walker.nextNode(); node; node = walker.nextNode()) {
            const parent = node.parentElement;

            if (parent && parent.checkVisibility()) {
                texts.push(node.textContent.trim());
            }
        }

        for (const element of document.querySelectorAll(
            '[aria-label], [placeholder], [title]',
        )) {
            for (const name of ['aria-label', 'placeholder', 'title']) {
                texts.push((element.getAttribute(name) ?? '').trim());
            }
        }

        return {
            hasMain: main !== null,
            mainText: main?.innerText.trim() ?? '',
            texts: [...new Set(texts)],
        };
    });
    const problems = [];

    if (!found.hasMain) {
        problems.push('no main landmark');
    } else if (found.mainText === '') {
        problems.push('main landmark is blank');
    }

    for (const text of found.texts) {
        if (RAW_KEY.test(text) && !NOT_A_KEY.test(text)) {
            problems.push(`raw translation key: ${text}`);
        }
    }

    return problems;
}

/** Same-origin paths the page links to or carries in its Inertia props (`href`, `url` values). */
async function links(page) {
    return page.evaluate(() => {
        const paths = new Set();
        const add = (value) => {
            try {
                const url = new URL(value, window.location.href);

                if (url.origin === window.location.origin) {
                    paths.add(url.pathname);
                }
            } catch {
                // Not a URL.
            }
        };

        for (const anchor of document.querySelectorAll('a[href]')) {
            add(anchor.getAttribute('href'));
        }

        const data = document.querySelector('script[data-page]')?.textContent;
        const walk = (value) => {
            if (typeof value === 'string' && value.startsWith('/')) {
                add(value);
            } else if (value !== null && typeof value === 'object') {
                Object.values(value).forEach(walk);
            }
        };

        try {
            walk(JSON.parse(data ?? 'null'));
        } catch {
            // Encrypted or missing page data: anchors only.
        }

        return [...paths];
    });
}
