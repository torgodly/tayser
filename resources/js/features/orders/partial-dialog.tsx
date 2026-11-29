import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import merchant from '@/routes/merchant';

import { DecisionButtons } from './decision-buttons';
import { OrderSelect } from './order-select';
import { keptInstallment } from './order-summary';
import type { OrderDetails, RejectionReason } from './types';

const ITEM_REASONS: RejectionReason[] = [
    'out_of_stock',
    'defective',
    'no_delivery_area',
];

/**
 * «رفض جزئي» (MW-3.2 4148:58152): one product is rejected with its reason and the rest accepted; the customer's
 * installment is recalculated (shown before confirming, «12 × 375.00 د.ل»; for cash the new amount) and they may
 * cancel the whole order within 24 hours. The product and the reason are chosen in their rows.
 */
export function PartialDialog({
    order,
    onClose,
}: {
    order: OrderDetails;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('orders');
    const lines = order.items.filter((item) => item.status !== 'rejected');
    const [rejected, setRejected] = useState(lines.at(-1)?.public_id ?? '');
    const [reason, setReason] = useState<RejectionReason>('out_of_stock');
    const kept = lines.filter((item) => item.public_id !== rejected);
    const name = lines.find((item) => item.public_id === rejected)?.name ?? '';
    const installment = keptInstallment(t, order, kept, i18n.language);

    return (
        <ResultDialog
            title={t('partial.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('partial.description')}
            </p>
            <SummaryList
                divided
                className="bg-transparent px-0"
                entries={[
                    {
                        id: 'rejected',
                        label: t('partial.rejected'),
                        value: (
                            <OrderSelect
                                label={t('partial.rejected')}
                                value={rejected}
                                options={lines.map((item) => ({
                                    value: item.public_id,
                                    label: item.name,
                                }))}
                                onChange={setRejected}
                            />
                        ),
                    },
                    {
                        id: 'reason',
                        label: t('partial.reason'),
                        value: (
                            <OrderSelect
                                label={t('partial.reason')}
                                value={reason}
                                options={ITEM_REASONS.map((value) => ({
                                    value,
                                    label: t(`reasons.${value}`),
                                }))}
                                onChange={(next) =>
                                    setReason(next as RejectionReason)
                                }
                            />
                        ),
                    },
                    {
                        id: installment.id,
                        label: t(`partial.${installment.id}`),
                        value: installment.value,
                    },
                ]}
            />
            <Form
                {...merchant.orders.partialAcceptance.store.form(
                    order.public_id,
                )}
                transform={() => ({ items: [{ item: rejected, reason }] })}
                options={{ preserveScroll: true }}
                className="flex flex-col gap-2.5 pt-3 pb-8.5"
            >
                {({ processing, errors }) => (
                    <>
                        <DecisionButtons
                            confirm={t('partial.confirm', { item: name })}
                            processing={processing}
                            error={
                                errors.order ??
                                errors['items.0.reason'] ??
                                errors.items
                            }
                            onBack={onClose}
                        />
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
