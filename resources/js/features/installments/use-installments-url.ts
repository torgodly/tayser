import { router, usePage } from '@inertiajs/react';

import merchant from '@/routes/merchant';

import type { InstallmentTab } from './types';

/** The props a filter, tab or page change reloads. */
export const LIST_PROPS = ['installments', 'filters', 'month', 'branch'];

/**
 * The month's view lives in the URL (`?month=2026-11&tab=collected&installment=…`), so a refresh, a notification link
 * or the back button lands on the same view. Opening an installment reloads only its plan panel.
 */
export function useInstallmentsUrl() {
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;

    const visit = (
        changes: Record<string, string | null>,
        only: string[],
        onFinish?: () => void,
    ) => {
        const next: Record<string, string> = Object.fromEntries(
            params.entries(),
        );

        for (const [key, value] of Object.entries(changes)) {
            if (value === null) {
                delete next[key];
            } else {
                next[key] = value;
            }
        }

        router.get(merchant.installments.url(), next, {
            only,
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish,
        });
    };

    return {
        openPlan: (publicId: string) =>
            visit({ installment: publicId }, ['plan']),
        /** Closes the panel and gives focus back to the row's reference (Escape, ✕). */
        closePlan: (publicId: string) =>
            visit({ installment: null }, ['plan'], () =>
                document
                    .querySelector<HTMLElement>(
                        `[data-installment-trigger="${publicId}"]`,
                    )
                    ?.focus(),
            ),
        setTab: (tab: InstallmentTab | null) =>
            visit({ tab, page: null, installment: null }, [
                ...LIST_PROPS,
                'plan',
            ]),
    };
}
