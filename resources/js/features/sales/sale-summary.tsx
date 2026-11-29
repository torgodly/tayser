import type { TFunction } from 'i18next';

import { MoneyText } from '@/components/money-text';
import type { SummaryEntry } from '@/components/summary-list';
import { formatNumber } from '@/lib/format';

import type { SaleDetails, SaleRow } from './types';

type SummaryRow = 'order' | 'customer' | 'amount';

/** «سالم و.» or, before a customer is known, «الزبون». */
export function customerName(t: TFunction, sale: SaleRow): string {
    return sale.customer?.name ?? t('customer_fallback');
}

/** The sale's rows for a SummaryList: the order (the sale's reference until the order exists), customer, amount. */
export function saleSummary(
    t: TFunction,
    sale: SaleRow,
    rows: SummaryRow[] = ['order', 'customer', 'amount'],
): SummaryEntry[] {
    const values: Record<SummaryRow, SummaryEntry['value']> = {
        order: <bdi>{sale.order?.reference ?? sale.reference}</bdi>,
        customer: (
            <>
                {sale.customer?.name}
                {sale.customer?.name !== null && ' · '}
                <bdi dir="ltr">{sale.customer?.phone}</bdi>
            </>
        ),
        amount: <MoneyText dirham={sale.amount} />,
    };

    return rows
        .filter((row) => row !== 'customer' || sale.customer !== null)
        .map((row) => ({
            id: row,
            label: t(`rows.${row}`),
            value: values[row],
        }));
}

/** «الزبون قيد التفعيل» (4113:19447): the customer by name, the day of the bank's review, and the cart kept for them. */
export function pendingSummary(
    t: TFunction,
    sale: SaleDetails,
    locale: string,
): SummaryEntry[] {
    const activation = sale.activation;

    return [
        {
            id: 'customer',
            label: t('rows.customer'),
            value: customerName(t, sale),
        },
        {
            id: 'activation',
            label: t('rows.activation'),
            value:
                activation === null
                    ? t('pending.activation')
                    : t('pending.activation_day', {
                          day: formatNumber(activation.day, locale),
                          of: formatNumber(activation.of, locale),
                      }),
        },
        {
            id: 'cart',
            label: t('rows.cart'),
            value: t('pending.cart_saved', { reference: sale.reference }),
            emphasis: true,
        },
    ];
}
