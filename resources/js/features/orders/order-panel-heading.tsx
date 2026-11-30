import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { formatRelativeDateTime } from '@/lib/format';

import { timeLeft } from './order-deadline';
import type { OrderDetails } from './types';

export type PanelKind =
    | 'new'
    | 'cash'
    | 'split'
    | 'preparing'
    | 'ready'
    | 'with_driver'
    | 'delivered'
    | 'partial'
    | 'delivery_failed';

/** Which frame of MW-3.1 the order is drawn as. */
export function panelKind(order: OrderDetails): PanelKind {
    switch (order.status) {
        case 'new':
            return order.split
                ? 'split'
                : order.payment_type === 'cash'
                  ? 'cash'
                  : 'new';
        case 'ready':
        case 'with_driver':
        case 'delivery_failed':
            return order.status;
        case 'delivered':
        case 'completed':
            return 'delivered';
        case 'partially_rejected':
            return 'partial';
        default:
            return order.split ? 'split' : 'preparing';
    }
}

const tones = {
    new: 'warning',
    cash: 'info',
    split: 'info',
    preparing: 'info',
    ready: 'success',
    with_driver: 'info',
    delivered: 'success',
    partial: 'info',
    delivery_failed: 'danger',
} as const;

/**
 * The panel's heading (4148:54390, gap 6): the status tag (h22, radius 8: «جديد · يتبقى 18 ساعة», «كاش · يتبقى 20
 * ساعة», «طلب من محلين · قيد التجهيز»), the Heading/LG title naming the customer by first name, and what to do now.
 */
export function OrderPanelHeading({
    order,
    seconds,
}: {
    order: OrderDetails;
    seconds: number;
}) {
    const { t, i18n } = useTranslation('orders');
    const kind = panelKind(order);
    const left = timeLeft(t, seconds);
    const tag =
        kind === 'new' || kind === 'cash'
            ? t(`panel.tag.${kind}`, { left })
            : kind === 'split'
              ? t('panel.tag.split', {
                    status:
                        order.status === 'new'
                            ? left
                            : t(`status.${order.status}`),
                })
              : t(`status.${order.status}`);

    return (
        <div className="flex flex-col items-start gap-1.5">
            <Badge tone={tones[kind]} className="h-5.5 rounded-md ps-3 pe-2.5">
                {tag}
            </Badge>
            <p
                data-step-focus=""
                tabIndex={-1}
                className="text-2xl font-bold text-foreground outline-none"
            >
                {t(`panel.title.${kind}`, { name: order.customer_first_name })}
            </p>
            <p className="text-sm text-foreground-secondary">
                {t(`panel.sub.${kind}`, {
                    context: order.customer_gender ?? undefined,
                    time:
                        order.customer_decision_by === null
                            ? ''
                            : formatRelativeDateTime(
                                  order.customer_decision_by,
                                  i18n.language,
                              ),
                })}
            </p>
        </div>
    );
}
