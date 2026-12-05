import { useTranslation } from 'react-i18next';

import { Badge, BadgeDot } from '@/components/ui/badge';

import type { OrderRow, OrderStatus } from './types';

const tones = {
    new: 'warning',
    accepted: 'info',
    preparing: 'info',
    ready: 'success',
    with_driver: 'info',
    delivered: 'success',
    completed: 'success',
    rejected: 'danger',
    partially_rejected: 'info',
    auto_rejected: 'danger',
    cancelled_by_customer: 'neutral',
    on_hold: 'warning',
    delivery_failed: 'danger',
} as const satisfies Record<OrderStatus, string>;

/**
 * An order's status as the merchant reads it in the table (MW-3.0 «الحالة»): a dotted badge, «جديد» (or «جديد · كاش»)
 * in Warning, «قيد التجهيز» in Info, «جاهز» and «مسلّم» in Success, «رفضته» and «مرفوض تلقائياً» in Danger and
 * «ألغاه الزبون» in Neutral («ألغته الزبونة» for a woman, the customer's gender as the i18next context).
 */
export function OrderStatusBadge({
    order,
}: {
    order: Pick<OrderRow, 'status' | 'payment_type' | 'customer_gender'>;
}) {
    const { t } = useTranslation('orders');
    const cash = order.status === 'new' && order.payment_type === 'cash';

    return (
        <Badge tone={tones[order.status]}>
            <BadgeDot />
            {t(cash ? 'status.new_cash' : `status.${order.status}`, {
                context: order.customer_gender ?? undefined,
            })}
        </Badge>
    );
}
