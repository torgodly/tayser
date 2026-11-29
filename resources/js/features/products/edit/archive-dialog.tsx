import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { formatList, formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { ImpactDialog } from '../impact-dialog';
import type { ProductDetails } from '../types';

/**
 * «أرشفة المنتج» (MW-2.1 4133:44594): archive instead of delete; the product leaves the store at once, open orders
 * complete at their price, active bundles holding it stop, and it comes back from «مؤرشف».
 */
export function ArchiveDialog({
    product,
    onClose,
}: {
    product: ProductDetails;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);

    return (
        <ImpactDialog
            title={t('archive.title', { name: product.name })}
            description={t('archive.description')}
            rows={[
                {
                    label: t('archive.open_orders'),
                    value: formatNumber(product.open_orders, i18n.language),
                },
                {
                    label: t('archive.bundles'),
                    value:
                        product.active_bundles.length === 0
                            ? t('archive.no_bundles')
                            : formatList(product.active_bundles, i18n.language),
                },
            ]}
            confirmLabel={t('archive.confirm')}
            cancelLabel={t('common.back')}
            processing={processing}
            error={error}
            onClose={onClose}
            onConfirm={() =>
                router.post(
                    merchant.products.archive.store.url(product.public_id),
                    {},
                    {
                        onStart: () => setProcessing(true),
                        onFinish: () => setProcessing(false),
                        onError: (errors) =>
                            setError(Object.values(errors)[0] ?? null),
                    },
                )
            }
        />
    );
}
