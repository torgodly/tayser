import { router, usePage } from '@inertiajs/react';

import merchant from '@/routes/merchant';

/**
 * The open transfer lives in the URL (`?transfer=…`), so a refresh or the back button keeps its panel; opening one
 * reloads only the panel. Closing gives focus back to the transfer's name in the table.
 */
export function useTransfersUrl() {
    const { url } = usePage();
    const params = Object.fromEntries(
        new URL(url, 'http://localhost').searchParams.entries(),
    );

    const visit = (transfer: string | null, onFinish?: () => void) => {
        const { transfer: _open, ...rest } = params;

        router.get(
            merchant.installments.transfers.url(),
            transfer === null ? rest : { ...rest, transfer },
            {
                only: ['transfer'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish,
            },
        );
    };

    return {
        open: (publicId: string) => visit(publicId),
        close: (publicId: string) =>
            visit(null, () =>
                document
                    .querySelector<HTMLElement>(
                        `[data-transfer-trigger="${publicId}"]`,
                    )
                    ?.focus(),
            ),
    };
}
