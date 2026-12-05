import { useForm } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ConfirmDialog } from '@/components/confirm-dialog';
import merchant from '@/routes/merchant';

import type { DeliveryDetails } from './types';

/**
 * «إرجاع للفرع» on a failed delivery (MW-4.2; Figma draws only the automatic return after two attempts): the
 * customer collects it from the branch with the pickup code within 3 days. Confirmed in the kit's Dialog.
 */
export function ReturnDialog({
    order,
    onClose,
}: {
    order: DeliveryDetails;
    onClose: () => void;
}) {
    const { t } = useTranslation('delivery');
    const form = useForm<{ order?: string }>({});

    return (
        <ConfirmDialog
            open
            onOpenChange={(open) => !open && onClose()}
            title={t('return.title', { reference: order.reference })}
            description={t('return.description', { branch: order.branch.name })}
            confirmLabel={t('return.confirm')}
            cancelLabel={t('return.cancel')}
            processing={form.processing}
            error={form.errors.order ?? null}
            onConfirm={() =>
                form.post(merchant.delivery.return.store.url(order.public_id), {
                    preserveScroll: true,
                })
            }
        />
    );
}
