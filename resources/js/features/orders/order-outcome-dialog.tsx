import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { outcome, type OutcomeKind } from './order-outcomes';
import type { OrderDetails } from './types';

/**
 * The window after a decision, or for a closed order (MW-3.2 «تم القبول» / «تم الرفض الجزئي» / «تم رفض الطلب», MW-3.4
 * «رُفض تلقائياً» / «ألغاه الزبون»): the outcome, its rows and «العودة إلى الطلبات». After an acceptance «بدء التجهيز»
 * starts preparing and the panel shows the order in preparation.
 */
export function OrderOutcomeDialog({
    kind,
    order,
    hours,
    onPrepared,
    onClose,
}: {
    kind: OutcomeKind;
    order: OrderDetails;
    hours: number;
    onPrepared: () => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('orders');
    const content = outcome(t, kind, order, i18n.language, hours);
    const back = (
        <Button
            type="button"
            size="xl"
            variant={kind === 'accepted' ? 'ghost' : 'default'}
            onClick={onClose}
        >
            {t('results.back_to_orders')}
        </Button>
    );

    return (
        <ResultDialog
            title={content.title}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <ResultPanel
                icon={content.icon}
                tone={content.tone}
                title={content.heading}
                description={content.description}
            />
            <SummaryList entries={content.entries} />
            {kind === 'accepted' && order.status === 'accepted' ? (
                <Form
                    {...merchant.orders.preparation.store.form(order.public_id)}
                    options={{ preserveScroll: true }}
                    onSuccess={onPrepared}
                    className="flex flex-col gap-2.5 pt-3 pb-8.5"
                >
                    {({ processing }) => (
                        <>
                            <Button
                                type="submit"
                                size="xl"
                                loading={processing}
                            >
                                {t('results.start_preparing')}
                            </Button>
                            {back}
                        </>
                    )}
                </Form>
            ) : (
                <div className="flex flex-col gap-2.5 pt-3 pb-8.5">{back}</div>
            )}
        </ResultDialog>
    );
}
