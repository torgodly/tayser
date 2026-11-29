import type { TFunction } from 'i18next';

import type { SummaryEntry } from '@/components/summary-list';
import { formatMoney } from '@/lib/format';

import type { OrderDetails, OrderItem } from './types';

/** «12 × 393.00 د.ل». */
export function planText(
    t: TFunction,
    order: OrderDetails,
    locale: string,
): string {
    return order.plan_months === null || order.monthly_amount === null
        ? ''
        : t('orders:panel.rows.plan_value', {
              months: order.plan_months,
              amount: formatMoney(order.monthly_amount, locale),
          });
}

/** «من فرع قرجي» or «توصيل · الظهرة». */
export function fulfilmentText(t: TFunction, order: OrderDetails): string {
    return order.fulfilment === 'delivery'
        ? t('orders:panel.rows.delivery_value', {
              address: order.delivery_address ?? '',
          })
        : t('orders:panel.rows.pickup_value', { branch: order.branch.name });
}

/**
 * The details box of the side panel (4148:54398), as each frame draws it: the customer (abbreviated, masked phone);
 * the plan, or for cash the way of paying and the amount due, or for a two-store order this store's part and the
 * whole order; the order value while it waits for a reply, the collection once accepted; then Tayser's share and the
 * store's net (Text/Brand), which the server leaves out for sellers.
 */
export function orderSummary(
    t: TFunction,
    order: OrderDetails,
    locale: string,
): SummaryEntry[] {
    const money = (dirham: number) => formatMoney(dirham, locale);
    const row = (
        id: string,
        value: string,
        emphasis = false,
    ): SummaryEntry => ({
        id,
        label: t(`orders:panel.rows.${id}`),
        value,
        emphasis,
    });
    const waiting = order.status === 'new' || order.status === 'on_hold';
    const entries = [
        row(
            'customer',
            t('orders:panel.rows.customer_value', {
                name: order.customer.name,
                phone: order.customer.phone,
            }),
        ),
    ];

    if (order.payment_type === 'cash') {
        entries.push(
            row('payment', t('orders:panel.rows.payment_cash')),
            row('due', money(order.total_amount)),
        );
    } else if (order.split) {
        entries.push(
            row('your_plan', planText(t, order, locale)),
            row(
                'whole_order',
                t('orders:panel.rows.whole_order_value', {
                    reference: order.reference,
                }),
            ),
        );
    } else {
        entries.push(row('plan', planText(t, order, locale)));
        entries.push(
            waiting
                ? row('total', money(order.total_amount))
                : row('fulfilment', fulfilmentText(t, order)),
        );
    }

    const showShare = waiting || order.split || order.payment_type === 'cash';

    if (showShare && order.tayser_share_amount !== undefined) {
        entries.push(row('share', money(order.tayser_share_amount)));
    }

    if (order.merchant_net_amount !== undefined) {
        entries.push(row('net', money(order.merchant_net_amount), true));
    }

    return entries;
}

/**
 * What the customer pays after a partial rejection (MW-3.2 «رفض جزئي»): the monthly installment of the kept lines on
 * the same plan («12 × 375.00 د.ل»), or for cash the new amount.
 */
export function keptInstallment(
    t: TFunction,
    order: OrderDetails,
    kept: OrderItem[],
    locale: string,
): { id: 'new_installment' | 'new_total'; value: string } {
    if (order.payment_type === 'cash' || order.plan_months === null) {
        return {
            id: 'new_total',
            value: formatMoney(
                kept.reduce((sum, item) => sum + item.line_amount, 0),
                locale,
            ),
        };
    }

    return {
        id: 'new_installment',
        value: t('orders:panel.rows.plan_value', {
            months: order.plan_months,
            amount: formatMoney(
                kept.reduce((sum, item) => sum + (item.monthly_amount ?? 0), 0),
                locale,
            ),
        }),
    };
}
