import type { TFunction } from 'i18next';

import type { TimelineEvent } from '@/components/timeline';
import { formatMoney, formatRelativeDateTime } from '@/lib/format';

import { awaitsReply, timeLeft } from './order-deadline';
import { fulfilmentText } from './order-summary';
import type { OrderDetails } from './types';

type Stage = 'placed' | 'decide' | 'preparing' | 'handover' | 'paid';

/** How far the order has come, as the panel's five stages count it. */
function reached(order: OrderDetails): number {
    if (awaitsReply(order)) {
        return 1;
    }

    switch (order.status) {
        case 'accepted':
        case 'preparing':
        case 'partially_rejected':
            return 2;
        case 'ready':
        case 'with_driver':
        case 'delivery_failed':
            return 3;
        default:
            return 4;
    }
}

/**
 * «مراحل الطلب» (4148:54417) as the merchant follows it: the customer's order, the store's answer (time left while it
 * waits; «قبلته» / «قُبل تلقائياً» with the time once accepted), preparation at the branch, the handover with the
 * pickup code (from the branch or delivery) and the bank's installments (or cash on collection). Stages before the
 * current one are done, the current one is highlighted.
 */
export function orderTimeline(
    t: TFunction,
    order: OrderDetails,
    seconds: number,
    locale: string,
): TimelineEvent[] {
    const at = (value: string | null) =>
        value === null ? undefined : formatRelativeDateTime(value, locale);
    const current = reached(order);
    const accepted = order.auto_accepted
        ? 'auto_accepted'
        : order.status === 'partially_rejected'
          ? 'partial'
          : 'accepted';
    const stages: Record<Stage, { title: string; time?: string }> = {
        placed: {
            title: t('orders:panel.timeline.placed'),
            time: at(order.created_at),
        },
        decide:
            current === 1
                ? {
                      title: t('orders:panel.timeline.decide'),
                      time: timeLeft(t, seconds),
                  }
                : {
                      title: t(`orders:panel.timeline.${accepted}`),
                      time: order.auto_accepted
                          ? t('orders:panel.timeline.auto_accepted_time')
                          : at(order.accepted_at),
                  },
        preparing: {
            title: t('orders:panel.timeline.preparing'),
            time:
                current > 2
                    ? at(order.ready_at)
                    : t('orders:panel.timeline.at_branch', {
                          branch: order.branch.name,
                      }),
        },
        handover: {
            title: t('orders:panel.timeline.handover'),
            time:
                current > 3 ? at(order.delivered_at) : fulfilmentText(t, order),
        },
        paid: {
            title: t(
                order.payment_type === 'cash'
                    ? 'orders:panel.timeline.cash_title'
                    : 'orders:panel.timeline.installments',
            ),
            time:
                order.payment_type === 'cash' || order.monthly_amount === null
                    ? t('orders:panel.timeline.cash_time')
                    : t('orders:panel.timeline.installments_time', {
                          months: order.plan_months,
                          amount: formatMoney(order.monthly_amount, locale),
                      }),
        },
    };

    return (['placed', 'decide', 'preparing', 'handover', 'paid'] as const).map(
        (stage, index) => ({
            ...stages[stage],
            state:
                index < current
                    ? 'done'
                    : index === current
                      ? 'current'
                      : 'upcoming',
        }),
    );
}
