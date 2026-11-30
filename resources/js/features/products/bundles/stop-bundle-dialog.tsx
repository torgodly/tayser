import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { ImpactDialog } from '../impact-dialog';
import type { BundleRow, BundlesPanel } from '../types';

/**
 * «إيقاف الباقة» (MW-2.4 4133:43962): the bundle leaves the offers at once and open orders complete at their price;
 * it can be turned on again while fewer than 3 are active. Shows its open orders («الطلبات القائمة») and how many stay
 * active.
 */
export function StopBundleDialog({
    bundle,
    panel,
    onClose,
    onStopped,
}: {
    bundle: BundleRow;
    panel: BundlesPanel;
    onClose: () => void;
    onStopped: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const after = bundle.status === 'active' ? panel.active - 1 : panel.active;

    return (
        <ImpactDialog
            title={t('bundles.stop_title', { name: bundle.name })}
            description={t('bundles.stop_description')}
            rows={[
                {
                    label: t('bundles.open_orders'),
                    value: formatNumber(bundle.open_orders, i18n.language),
                },
                {
                    label: t('bundles.active_after'),
                    value: t('bundles.of_max', {
                        active: formatNumber(after, i18n.language),
                        max: formatNumber(panel.max, i18n.language),
                    }),
                },
            ]}
            confirmLabel={t('bundles.stop')}
            cancelLabel={t('common.back')}
            processing={processing}
            error={error}
            onClose={onClose}
            onConfirm={() =>
                router.post(
                    merchant.bundles.stop.url(bundle.public_id),
                    {},
                    {
                        preserveScroll: true,
                        preserveState: true,
                        onStart: () => setProcessing(true),
                        onFinish: () => setProcessing(false),
                        onError: (errors) =>
                            setError(Object.values(errors)[0] ?? null),
                        onSuccess: onStopped,
                    },
                )
            }
        />
    );
}
