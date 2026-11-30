import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { ImpactDialog } from './impact-dialog';

/**
 * The selection bar's «إخفاء» (MW-2.0): the kit's impact confirmation (stacked xl actions, like «أرشفة المنتج»
 * 4133:44594) in the brand tone, because the store's hide is reversible with «إظهار». It states what changes: the
 * products leave the customers' view, keep their prices and stock, and their bundles stop and come back with them.
 */
export function BulkHideDialog({
    publicIds,
    names,
    onClose,
}: {
    publicIds: string[];
    names: string[];
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const count = publicIds.length;
    const plural = {
        count,
        formatted: formatNumber(count, i18n.language),
        name: names[0] ?? '',
    };

    return (
        <ImpactDialog
            tone="brand"
            title={t('bulk.hide_title', plural)}
            description={t('bulk.hide_description', plural)}
            rows={[
                {
                    label: t('bulk.hide_rows.products'),
                    value: formatNumber(count, i18n.language),
                },
                {
                    label: t('bulk.hide_rows.customers'),
                    value: t('bulk.hide_rows.customers_value'),
                },
                {
                    label: t('bulk.hide_rows.bundles'),
                    value: t('bulk.hide_rows.bundles_value'),
                },
            ]}
            confirmLabel={t('bulk.hide')}
            cancelLabel={t('common.back')}
            processing={processing}
            error={error}
            onClose={onClose}
            onConfirm={() =>
                router.put(
                    merchant.products.visibility.update.url(),
                    { products: publicIds, hidden: true },
                    {
                        preserveScroll: true,
                        onStart: () => setProcessing(true),
                        onFinish: () => setProcessing(false),
                        onSuccess: onClose,
                        onError: (errors) =>
                            setError(Object.values(errors)[0] ?? null),
                    },
                )
            }
        />
    );
}
