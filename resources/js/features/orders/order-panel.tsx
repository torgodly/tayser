import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { SummaryList } from '@/components/summary-list';
import { Timeline } from '@/components/timeline';
import { secondsBetween, useNow } from '@/hooks/use-now';

import { awaitsReply } from './order-deadline';
import { OrderItemCard } from './order-item-card';
import {
    OrderPanelActions,
    type PanelStage,
    type PanelStep,
} from './order-panel-actions';
import { OrderPanelHeading } from './order-panel-heading';
import { orderSummary } from './order-summary';
import { orderTimeline } from './order-timeline';
import type { OrderDetails, OrdersPageProps } from './types';

function stageOf(order: OrderDetails): PanelStage {
    switch (order.status) {
        case 'new':
            return 'decide';
        case 'accepted':
        case 'preparing':
            return 'prepare';
        case 'ready':
            return 'handover';
        case 'partially_rejected':
            return 'partial';
        default:
            return 'none';
    }
}

/**
 * The order's side panel (MW-3.1 Drawer 4148:54386, 480 at the inline end, p24 gap16): the reference and close, the
 * heading, a card per product at its locked price, the details box, «مراحل الطلب» and the decision bar. The countdown
 * follows the shared minute clock; at zero the decisions turn off (the server refuses them too).
 */
export function OrderPanel({
    order,
    open,
    can,
    onClose,
    onStep,
}: {
    order: OrderDetails;
    open: boolean;
    can: OrdersPageProps['can'];
    onClose: () => void;
    onStep: (step: PanelStep) => void;
}) {
    const { t, i18n } = useTranslation('orders');
    const waiting = awaitsReply(order) && !order.deadline_paused;
    const now = useNow();
    const seconds = waiting ? secondsBetween(now, order.respond_by) : 0;

    return (
        <DetailSheet
            title={order.reference}
            variant="flow"
            open={open}
            onOpenChange={(next) => !next && onClose()}
            focusTitle
            footerClassName="flex-col items-stretch gap-2.5 border-t-0 pt-3 pb-6"
            actions={
                <OrderPanelActions
                    stage={stageOf(order)}
                    cash={order.payment_type === 'cash'}
                    single={order.items.length < 2}
                    canRespond={can.respond}
                    canHandOver={can.handover}
                    canPreparePartial={can.prepare_partial}
                    order={order.public_id}
                    deadlinePassed={waiting && seconds === 0}
                    onStep={onStep}
                />
            }
        >
            <OrderPanelHeading order={order} seconds={seconds} />
            <div className="flex flex-col gap-3">
                {order.items.map((item) => (
                    <OrderItemCard
                        key={item.public_id}
                        item={item}
                        branch={order.branch.name}
                        cash={order.payment_type === 'cash'}
                    />
                ))}
            </div>
            <SummaryList entries={orderSummary(t, order, i18n.language)} />
            <section className="flex flex-col">
                <h3 className="pt-4 pb-2 text-lg font-bold text-foreground">
                    {t('panel.timeline.title')}
                </h3>
                <Timeline
                    events={orderTimeline(t, order, seconds, i18n.language)}
                />
            </section>
        </DetailSheet>
    );
}
