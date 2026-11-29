import { router, usePage } from '@inertiajs/react';

import merchant from '@/routes/merchant';

import type { OrderTab } from './types';

/** The props a filter or tab change reloads. */
export const LIST_PROPS = ['orders', 'filters', 'counts', 'branch'];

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
            visit({ order: null }, ['order'], () =>
                document
                    .querySelector<HTMLElement>(
                        `[data-order-trigger="${publicId}"]`,
                    )
                    ?.focus(),
            ),
        /** After a decision: back to the list with fresh rows and counts. */
        closeAndRefresh: () => visit({ order: null }, ['order', ...LIST_PROPS]),
        setTab: (tab: OrderTab | null) =>
            visit({ status: tab ?? 'all', page: null, order: null }, [
                ...LIST_PROPS,
                'order',
            ]),
    };
}
