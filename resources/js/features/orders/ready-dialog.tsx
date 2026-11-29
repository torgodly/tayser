import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import merchant from '@/routes/merchant';

import { DecisionButtons } from './decision-buttons';
import { fulfilmentText } from './order-summary';
import type { OrderDetails } from './types';

/**
 * «الطلب جاهز؟» (MW-3.3 «جاهز · تأكيد» 4148:59436): the customer is told the order is ready and it moves to «جاهزة»
 * for the pickup code or a driver; check and pack it first. The order and how it is collected, then «نعم، الطلب جاهز»
 * over «ليس بعد».
 */
export function ReadyDialog({
    order,
    onClose,
}: {
    order: OrderDetails;
    onClose: () => void;
}) {
    const { t } = useTranslation('orders');

    return (
        <ResultDialog
            title={t('ready.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('ready.description')}
            </p>
            <SummaryList
                divided
                className="bg-transparent px-0"
                entries={[
                    {
                        id: 'order',
                        label: t('results.order'),
                        value: <bdi>{order.reference}</bdi>,
                    },
                    {
                        id: 'fulfilment',
                        label: t('results.fulfilment'),
                        value: fulfilmentText(t, order),
                    },
                ]}
            />
            <Form
                {...merchant.orders.ready.store.form(order.public_id)}
                options={{ preserveScroll: true }}
                onSuccess={onClose}
                className="flex flex-col gap-2.5 pt-3 pb-8.5"
            >
                {({ processing, errors }) => (
                    <>
                        <DecisionButtons
                            confirm={t('ready.confirm')}
                            back={t('ready.back')}
                            processing={processing}
                            error={errors.order}
                            onBack={onClose}
                        />
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
