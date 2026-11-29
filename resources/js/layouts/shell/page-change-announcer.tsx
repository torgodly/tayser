import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

/** Set before a full reload (language switch) so focus lands on the page heading afterwards, not on `<body>`. */
export const FOCUS_PAGE_AFTER_RELOAD = 'tayser.focus-page';

/** Focuses the page heading (`h1`, focusable with tabIndex -1), else `main`; returns the page's name. */
function focusPage(): string | null {
    const main = document.getElementById('main-content');
    const header = main?.querySelector<HTMLElement>('[data-page-name]');
    const heading = main?.querySelector<HTMLElement>('h1') ?? main;
    heading?.focus({ preventScroll: true });

    return header?.dataset.pageName ?? heading?.textContent ?? null;
}

/**
 * After a client-side visit to another page (WCAG 2.4.3, 4.1.3): moves focus to the new page's heading and announces
 * its name in a polite live region. Filter, sort and paging visits stay on the same path and keep focus where it is.
 */
export function PageChangeAnnouncer() {
    const { t } = useTranslation('shell');
    const [message, setMessage] = useState('');

    useEffect(() => {
        let path = window.location.pathname;

        try {
            if (window.sessionStorage.getItem(FOCUS_PAGE_AFTER_RELOAD)) {
                window.sessionStorage.removeItem(FOCUS_PAGE_AFTER_RELOAD);
                focusPage();
            }
        } catch {
            // Storage is disabled: focus stays where the browser puts it.
        }

        return router.on('navigate', () => {
            const next = window.location.pathname;

            if (next === path) {
                return;
            }

            path = next;
            // Wait for the new page to render before moving focus.
            window.requestAnimationFrame(() => {
                const name = focusPage();
                setMessage(
                    name === null ? '' : t('page_changed', { title: name }),
                );
            });
        });
    }, [t]);

    return (
        <p role="status" className="sr-only">
            {message}
        </p>
    );
}
