import type { TFunction } from 'i18next';

import type { SummaryEntry } from '@/components/summary-list';
import { formatMoney } from '@/lib/format';

import { monthName } from './installment-text';
import type { PlanDetails } from './types';

/**
 * The plan's details box (4176:82916): the order's value, what was collected and what remains, then the last
 * installment: in Text/Info with the month it replaced when an installment moved to the end (4176:83813), or, when the
 * customer moved their salary to another bank, «الحالة · موقوف عن الشراء» in Text/Danger (4176:84065).
 */
export function planSummary(
    t: TFunction,
    plan: PlanDetails,
    locale: string,
): SummaryEntry[] {
    const money = (dirham: number) => formatMoney(dirham, locale);
    const moved = plan.ends_on.slice(0, 7) !== plan.first_ends_on.slice(0, 7);
    const last: SummaryEntry = plan.salary_moved
        ? {
              id: 'status',
              label: t('plan.status'),
              value: t('plan.status_salary_moved'),
              tone: 'danger',
          }
        : {
              id: 'last',
              label: t('plan.last'),
              value: moved
                  ? t('plan.last_moved', {
                        month: monthName(plan.ends_on, locale),
                        original: monthName(plan.first_ends_on, locale, {
                            year: false,
                        }),
                    })
                  : monthName(plan.ends_on, locale),
              tone: moved ? 'info' : undefined,
          };

    return [
        {
            id: 'total',
            label: t('plan.order_total'),
            value: money(plan.total_amount),
        },
        { id: 'paid', label: t('plan.paid'), value: money(plan.paid_amount) },
        {
            id: 'remaining',
            label: t('plan.remaining'),
            value: money(plan.remaining_amount),
        },
        last,
    ];
}
