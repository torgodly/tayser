import { router, usePage } from '@inertiajs/react';

import merchant from '@/routes/merchant';

import type { ReplacementTab } from './types';

/** The props a filter or tab change reloads. */
export const LIST_PROPS = ['requests', 'filters', 'counts', 'branch'];

/** Focus the request's reference in the table, or the page heading when it left the list. */
function focusRequest(publicId: string): void {
    window.setTimeout(
        () =>
            (
                document.querySelector<HTMLElement>(
                    `[data-request-trigger="${publicId}"]`,
                ) ?? document.querySelector<HTMLElement>('main h1')
            )?.focus(),
        100,
    );
}

/**
 * The replacements page keeps its tab, filters and the open request in the URL (`?status=new&request=…`), so a refresh,
 * a notification or the back button lands on the same view. Opening a request reloads only its panel.
 */
export function useReplacementsUrl() {
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;

    const visit = (
        changes: Record<string, string | null>,
        only: string[],
        onFinish?: () => void,
    ) => {
        const next: Record<string, string> = {};

        for (const [key, value] of [
            ...params.entries(),
            ...Object.entries(changes),
        ]) {
            if (value === null) {
                delete next[key];
            } else {
                next[key] = value;
            }
        }

        router.get(merchant.exchanges.url(), next, {
            only,
            preserveState: true,
            preserveScroll: true,
            onFinish,
        });
    };

    return {
        openRequest: (publicId: string) =>
            visit({ request: publicId }, ['request']),
        /** Closes the panel and gives focus back to the request's reference (Escape, ✕). */
        closeRequest: (publicId: string) =>
            visit({ request: null }, ['request'], () => focusRequest(publicId)),
        /** After a decision's window: back to the list with fresh rows and counts. */
        closeAndRefresh: (publicId?: string) =>
            visit({ request: null }, ['request', ...LIST_PROPS], () =>
                publicId === undefined ? undefined : focusRequest(publicId),
            ),
        /** Reloads the open request and the list after a step that keeps the panel open. */
        refresh: () => router.reload({ only: ['request', ...LIST_PROPS] }),
        setTab: (tab: ReplacementTab | null) =>
            visit({ status: tab ?? 'all', page: null, request: null }, [
                ...LIST_PROPS,
                'request',
            ]),
    };
}
