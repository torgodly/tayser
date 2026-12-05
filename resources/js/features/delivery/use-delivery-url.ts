import { router, usePage } from '@inertiajs/react';

import merchant from '@/routes/merchant';

import type { DeliveryTab } from './types';

/** The props a filter or tab change reloads. */
export const LIST_PROPS = [
    'orders',
    'filters',
    'counts',
    'branch',
    'active_drivers',
];

/**
 * The board keeps its tab, filters and the open order in the URL (`?tab=awaiting_driver&order=…`), so a refresh, a
 * link from a notification or the back button lands on the same view. Opening an order reloads only its panel; a tab
 * reloads the list and the counts.
 */
export function useDeliveryUrl() {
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

        router.get(merchant.delivery.url(), next, {
            only,
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish,
        });
    };

    return {
        openOrder: (publicId: string) =>
            visit({ order: publicId }, ['delivery']),
        /** Closes the panel and gives focus back to the order's reference in the table (Escape, ✕). */
        closeOrder: (publicId: string) =>
            visit({ order: null }, ['delivery'], () =>
                document
                    .querySelector<HTMLElement>(
                        `[data-order-trigger="${publicId}"]`,
                    )
                    ?.focus(),
            ),
        /** After a step: the panel shows the order where it is now, and the list and counts follow. */
        refresh: () => visit({}, ['delivery', ...LIST_PROPS]),
        /** Back to the list with fresh rows and counts («العودة إلى الطلبات»). */
        closeAndRefresh: () =>
            visit({ order: null }, ['delivery', ...LIST_PROPS]),
        setTab: (tab: DeliveryTab | null) =>
            visit({ tab, page: null, order: null }, [
                ...LIST_PROPS,
                'delivery',
            ]),
    };
}
