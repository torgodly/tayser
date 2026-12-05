import type { TFunction } from 'i18next';

import { formatDate, formatNumber } from '@/lib/format';

import type { InstallmentStatus } from './types';

/** Collected installments: taken from the salary, whether or not the bank has paid them on yet. */
export const COLLECTED: InstallmentStatus[] = ['deducted', 'transferred'];

/** A month («2026-11») as Figma writes it: «نوفمبر 2026», or «نوفمبر» without the year. */
export function monthName(
    month: string,
    locale: string,
    { year = true }: { year?: boolean } = {},
): string {
    return formatDate(`${month.slice(0, 7)}-01T00:00:00`, locale, {
        month: 'long',
        ...(year ? { year: 'numeric' } : {}),
    });
}

/** A day («2026-11-26» or a timestamp) as «26 نوفمبر», in Tripoli time. */
export function dayMonth(value: string, locale: string): string {
    return formatDate(
        value.length === 10 ? `${value}T00:00:00` : value,
        locale,
        {
            day: 'numeric',
            month: 'long',
            ...(value.length === 10 ? {} : { timeZone: 'Africa/Tripoli' }),
        },
    );
}

/** The month after `month` («2027-09» → «2027-10»): where a twice-failed installment goes after the plan's last. */
export function nextMonth(month: string): string {
    const year = Number(month.slice(0, 4));
    const index = Number(month.slice(5, 7));

    return index === 12
        ? `${year + 1}-01`
        : `${year}-${String(index + 1).padStart(2, '0')}`;
}

/** «124 قسطاً», «3 أقساط», «قسط واحد». */
export function installmentCount(
    t: TFunction,
    count: number,
    locale: string,
): string {
    return t('count', { count, formatted: formatNumber(count, locale) });
}

/** The customer's first name from the abbreviated «سالم و.» the store sees. */
export function firstName(customer: string): string {
    return customer.split(' ')[0] ?? customer;
}
