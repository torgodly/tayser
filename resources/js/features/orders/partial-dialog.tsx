import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import merchant from '@/routes/merchant';

import { DecisionButtons } from './decision-buttons';
import { ItemReasonSelect, OrderSelect } from './order-select';
import { keptInstallment } from './order-summary';
import type { OrderDetails, RejectionReason } from './types';
import { useDeadlinePassed } from './use-deadline-passed';

/**
 * «رفض جزئي» (MW-3.2 4148:58152): one product is rejected with its reason and the rest accepted; the customer's
 * installment is recalculated (shown before confirming, «12 × 375.00 د.ل»; for cash the new amount) and they may
 * cancel the whole order within 24 hours. List Cell rows as drawn: «يُرفض · سماعات JBL Tune 520» (a picker only for
 * three products or more), «السبب · نفد من المخزون» (the short reasons, changeable in place) and the new installment;
 * the action names the product by its noun, «رفض السماعات وقبول الباقي».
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
    const passed = useDeadlinePassed(order);
    const kept = lines.filter((item) => item.public_id !== rejected);
    const line = lines.find((item) => item.public_id === rejected);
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
                cells
                entries={[
                    {
                        id: 'rejected',
                        label: t('partial.rejected'),
                        value:
                            lines.length > 2 ? (
                                <OrderSelect
                                    bare
                                    label={t('partial.rejected')}
                                    value={rejected}
                                    options={lines.map((item) => ({
                                        value: item.public_id,
                                        label: item.name,
                                    }))}
                                    onChange={setRejected}
                                />
                            ) : (
                                (line?.name ?? '')
                            ),
                    },
                    {
                        id: 'reason',
                        label: t('partial.reason'),
                        value: (
                            <ItemReasonSelect
                                value={reason}
                                onChange={setReason}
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
                className="flex flex-col gap-2.5 pt-3"
            >
                {({ processing, errors }) => (
                    <DecisionButtons
                        confirm={t('partial.confirm', {
                            item: line?.noun ?? line?.name ?? '',
                        })}
                        processing={processing}
                        disabled={passed}
                        error={
                            errors.order ??
                            errors['items.0.reason'] ??
                            errors.items
                        }
                        onBack={onClose}
                    />
                )}
            </Form>
        </ResultDialog>
    );
}
