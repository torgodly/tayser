import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { BulkPriceDialog } from './bulk-price-dialog';
import type { ProductRow } from './types';

export type BulkAction = { action: 'hide' | 'price'; publicIds: string[] };

/**
 * The selection bar's windows: «إخفاء» archives the selected products after a confirmation (they leave the store at
 * once and come back from «مؤرشف»); «تعديل السعر» moves their prices by a percentage.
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

    return (
        <>
            <ConfirmDialog
                open={bulk?.action === 'hide'}
                onOpenChange={(open) => !open && onClose()}
                tone="danger"
                title={t('bulk.hide_title', {
                    count,
                    formatted: formatNumber(count, i18n.language),
                })}
                description={t('bulk.hide_description')}
                confirmLabel={t('bulk.hide_confirm')}
                cancelLabel={t('common.back')}
                processing={processing}
                onConfirm={() =>
                    router.post(
                        merchant.products.archiveMany.store.url(),
                        { products: bulk?.publicIds ?? [] },
                        {
                            preserveScroll: true,
                            onStart: () => setProcessing(true),
                            onFinish: () => setProcessing(false),
                            onSuccess: onClose,
                        },
                    )
                }
            />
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
