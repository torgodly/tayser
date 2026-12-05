import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { DecisionButtons } from './decision-buttons';
import type { OrderRow } from './types';

/**
 * «قبول المحدد» asks first, as a single acceptance does (MW-3.2 «تأكيد توفر الطلب» 4148:56632, same window): the new
 * orders among the selection as List Cell rows (the reference and its products), then «قبول 3 طلبات» over «تراجع». Each
 * order is accepted on its own; the result toast names any that went on hold or could not be accepted.
 */
export function BulkAcceptDialog({
    orders,
    onAccepted,
    onClose,
}: {
    orders: OrderRow[];
    onAccepted: () => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('orders');
    const count = {
        count: orders.length,
        formatted: formatNumber(orders.length, i18n.language),
    };

    return (
        <ResultDialog
            title={t('bulk_confirm.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('bulk_confirm.description', count)}
            </p>
            <SummaryList
                cells
                entries={orders.map((order) => ({
                    id: order.public_id,
                    label: order.reference,
                    value: order.items.join(' + '),
                }))}
            />
            <Form
                {...merchant.orders.acceptances.store.form()}
                transform={(data) => ({
                    ...data,
                    orders: orders.map((order) => order.public_id),
                })}
                options={{ preserveScroll: true }}
                onSuccess={onAccepted}
                className="flex flex-col gap-2.5 pt-3"
            >
                {({ processing, errors }) => (
                    <DecisionButtons
                        confirm={t('bulk_confirm.confirm', count)}
                        processing={processing}
                        error={errors.orders}
                        onBack={onClose}
                    />
                )}
            </Form>
        </ResultDialog>
    );
}
