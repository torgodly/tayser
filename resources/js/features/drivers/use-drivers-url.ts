import { router, usePage } from '@inertiajs/react';

import merchant from '@/routes/merchant';

/** The props a filter or KPI change reloads. */
export const LIST_PROPS = ['drivers', 'filters', 'counts', 'branch'];

/**
 * The registry keeps its status, search, branch and the open driver in the URL (`?status=active&driver=…`). `?add=1`
 * (from «تعيين سائق · لا سائقين») opens «إضافة سائق».
 */
export function useDriversUrl() {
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

        router.get(merchant.delivery.drivers.url(), next, {
            only,
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish,
        });
    };

    return {
        adding: params.get('add') === '1',
        /** Opens a driver's panel; `then` runs once it has loaded (a window over it). */
        openDriver: (publicId: string, then?: () => void) =>
            visit({ driver: publicId, add: null }, ['driver'], then),
        closeDriver: (publicId: string) =>
            visit({ driver: null }, ['driver'], () =>
                document
                    .querySelector<HTMLElement>(
                        `[data-driver-trigger="${publicId}"]`,
                    )
                    ?.focus(),
            ),
        closeAdd: () => visit({ add: null }, []),
        setStatus: (status: 'active' | 'suspended' | null) =>
            visit({ status, page: null, driver: null }, LIST_PROPS),
    };
}
