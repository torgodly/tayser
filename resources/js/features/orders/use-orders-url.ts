import { router, usePage } from '@inertiajs/react';

import merchant from '@/routes/merchant';

import type { OrderTab } from './types';

/** The props a filter or tab change reloads; `shell_counts` keeps the sidebar's «الطلبات» pill in step. */
export const LIST_PROPS = [
    'orders',
    'filters',
    'counts',
    'branch',
    'shell_counts',
];

/**
 * Focus the order's reference in the table, or the page heading when the order left the list (m13); after the closing
 * window has handed focus back, so the list's fresh rows are in place.
 */
function focusOrder(publicId: string): void {
    window.setTimeout(
        () =>
            (
                document.querySelector<HTMLElement>(
                    `[data-order-trigger="${publicId}"]`,
                ) ?? document.querySelector<HTMLElement>('main h1')
            )?.focus(),
        100,
    );
}

/**
 * The orders page keeps its tab, filters and the open order in the URL (`?status=new&order=…`), so a refresh, a link
 * from the home page or a notification, or the back button lands on the same view. Opening an order reloads only its
 * panel; a tab reloads the list and the counts.
 */
export function useOrdersUrl() {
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

        router.get(merchant.orders.url(), next, {
            only,
            preserveState: true,
            preserveScroll: true,
            onFinish,
        });
    };

    return {
        openOrder: (publicId: string) => visit({ order: publicId }, ['order']),
        /** Closes the panel and gives focus back to the order's reference in the table (Escape, ✕). */
        closeOrder: (publicId: string) =>
            visit({ order: null }, ['order'], () => focusOrder(publicId)),
        /** After a decision or a window: back to the list with fresh rows and counts, focus on the order (or the heading). */
        closeAndRefresh: (publicId?: string) =>
            visit({ order: null }, ['order', ...LIST_PROPS], () =>
                publicId === undefined ? undefined : focusOrder(publicId),
            ),
        setTab: (tab: OrderTab | null) =>
            visit({ status: tab ?? 'all', page: null, order: null }, [
                ...LIST_PROPS,
                'order',
            ]),
    };
}
