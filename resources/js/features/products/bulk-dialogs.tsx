import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { BulkKind } from './bulk-bar';
import { BulkHideDialog } from './bulk-hide-dialog';
import { BulkPriceDialog } from './bulk-price-dialog';
import type { ProductRow } from './types';

export type BulkAction = { action: BulkKind; publicIds: string[] };

/** Each confirmed bulk action's request: the store's show (undoing its hide) and publishing drafts. */
const requests = {
    show: (products: string[]) => ({
        url: merchant.products.visibility.update.url(),
        method: 'put' as const,
        data: { products, hidden: false },
    }),
    publish: (products: string[]) => ({
        url: merchant.products.publishMany.store.url(),
        method: 'post' as const,
        data: { products },
    }),
};

/**
 * The selection bar's windows: «إخفاء» hides the selected products from customers (BulkHideDialog: they keep their
 * status, stock and prices, and come back with «إظهار»), «إظهار» and «نشر» (the selected drafts that have an image)
 * confirm in a compact dialog, and «تعديل السعر» moves their prices by a percentage.
 */
export function BulkDialogs({
    bulk,
    rows,
    onClose,
}: {
    bulk: BulkAction | null;
    rows: ProductRow[];
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const [processing, setProcessing] = useState(false);
    const count = bulk?.publicIds.length ?? 0;
    const names = rows
        .filter((row) => bulk?.publicIds.includes(row.public_id))
        .map((row) => row.name);
    const kind =
        bulk !== null && (bulk.action === 'show' || bulk.action === 'publish')
            ? bulk.action
            : null;
    const plural = {
        count,
        formatted: formatNumber(count, i18n.language),
        name: names[0] ?? '',
    };

    return (
        <>
            <ConfirmDialog
                open={kind !== null}
                onOpenChange={(open) => !open && onClose()}
                tone="brand"
                title={kind === null ? '' : t(`bulk.${kind}_title`, plural)}
                description={
                    kind === null ? '' : t(`bulk.${kind}_description`, plural)
                }
                confirmLabel={kind === null ? '' : t(`bulk.${kind}`)}
                cancelLabel={t('common.back')}
                processing={processing}
                onConfirm={() => {
                    if (kind === null || bulk === null) {
                        return;
                    }

                    const request = requests[kind](bulk.publicIds);
                    router.visit(request.url, {
                        method: request.method,
                        data: request.data,
                        preserveScroll: true,
                        onStart: () => setProcessing(true),
                        onFinish: () => setProcessing(false),
                        onSuccess: onClose,
                    });
                }}
            />
            {bulk?.action === 'hide' && (
                <BulkHideDialog
                    publicIds={bulk.publicIds}
                    names={names}
                    onClose={onClose}
                />
            )}
            {bulk?.action === 'price' && (
                <BulkPriceDialog
                    publicIds={bulk.publicIds}
                    names={names}
                    onClose={onClose}
                />
            )}
        </>
    );
}
