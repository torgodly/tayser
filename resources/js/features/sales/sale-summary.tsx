import type { TFunction } from 'i18next';

import { MoneyText } from '@/components/money-text';
import type { SummaryEntry } from '@/components/summary-list';

import type { SaleRow } from './types';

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
