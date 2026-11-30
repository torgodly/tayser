import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';

import { outcome, type OutcomeKind } from './order-outcomes';
import { PrepareActions } from './prepare-actions';
import type { OrderDetails } from './types';

/**
 * The window after a decision, or for a closed order (MW-3.2 «تم القبول» / «تم الرفض الجزئي» / «تم رفض الطلب», MW-3.4
 * «رُفض تلقائياً» / «ألغاه الزبون»): the outcome, its rows and «العودة إلى الطلبات». After an acceptance «بدء التجهيز»
 * starts preparing and the panel shows the order in preparation; after a partial one it waits for the customer unless
 * the owner allowed preparing first (`canPreparePartial`).
 */
export function OrderOutcomeDialog({
    kind,
    order,
    hours,
    canPreparePartial,
    onPrepared,
    onClose,
}: {
    kind: OutcomeKind;
    order: OrderDetails;
    hours: number;
    canPreparePartial: boolean;
    onPrepared: () => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('orders');
    const content = outcome(t, kind, order, i18n.language, hours);
    const prepares =
        (kind === 'accepted' && order.status === 'accepted') ||
        (kind === 'partial' && order.status === 'partially_rejected');
    const back = (
        <Button
            type="button"
            size="xl"
            variant={prepares ? 'ghost' : 'default'}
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
            {prepares ? (
                <PrepareActions
                    order={order.public_id}
                    waiting={kind === 'partial' && !canPreparePartial}
                    onPrepared={onPrepared}
                >
                    {back}
                </PrepareActions>
            ) : (
                <div className="flex flex-col gap-2.5 pt-3">{back}</div>
            )}
        </ResultDialog>
    );
}
