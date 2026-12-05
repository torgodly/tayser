import type { TFunction } from 'i18next';

import type { SummaryEntry } from '@/components/summary-list';
import { formatMoney, formatNumber } from '@/lib/format';

import type { DriverDetails } from './types';

/** The orders out with the driver or assigned to them now. */
export function currentOrders(driver: DriverDetails) {
    return driver.today.filter((attempt) =>
        ['assigned', 'with_driver'].includes(attempt.status),
    );
}

/**
 * The driver panel's details (4160:68685): the masked phone, what they have now («1 · TS-10528»), delivered today and
 * the cash in custody (Brand when any), and the difference not settled (Danger when any).
 */
export function driverSummary(
    t: TFunction,
    driver: DriverDetails,
    locale: string,
): SummaryEntry[] {
    const current = currentOrders(driver);
    const number = (value: number) => formatNumber(value, locale);
    const difference = Math.abs(driver.unsettled_difference_amount);

    return [
        {
            id: 'phone',
            label: t('panel.phone'),
            value: <bdi dir="ltr">{driver.phone_masked}</bdi>,
        },
        {
            id: 'now',
            label: t('panel.now'),
            value:
                current.length === 0
                    ? t('panel.nothing')
                    : `${number(current.length)} · ${current.map((attempt) => attempt.order.reference).join('، ')}`,
        },
        {
            id: 'delivered',
            label: t('panel.delivered'),
            value: t('panel.orders', {
                count: driver.delivered_today_count,
                formatted: number(driver.delivered_today_count),
            }),
            emphasis: driver.delivered_today_count > 0,
        },
        {
            id: 'cash',
            label: t('panel.cash'),
            value: formatMoney(driver.cash_in_custody_amount, locale),
            emphasis: driver.cash_in_custody_amount > 0,
        },
        {
            id: 'difference',
            label: t('panel.difference'),
            value: formatMoney(difference, locale),
            tone: difference > 0 ? 'danger' : undefined,
        },
    ];
}
