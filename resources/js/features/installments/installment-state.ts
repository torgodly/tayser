import type { TFunction } from 'i18next';

import { COLLECTED, dayMonth, monthName } from './installment-text';
import type { InstallmentLine, InstallmentTiming } from './types';

/** How the store reads an installment (MW-6.0 «الحالة», MW-6.2 tag). */
export type InstallmentState =
    | 'failed'
    | 'salary_moved'
    | 'moved'
    | 'collected'
    | 'awaiting'
    | 'expected';

export const stateTones = {
    failed: 'warning',
    salary_moved: 'danger',
    moved: 'info',
    collected: 'success',
    awaiting: 'info',
    expected: 'neutral',
} as const satisfies Record<InstallmentState, string>;

type Line = InstallmentLine & InstallmentTiming;

/**
 * The installment's state for the store: collected first; then a customer who moved their salary to another bank (the
 * bank follows up, 4176:84065); a failed deduction waiting for its second attempt; moved to the end of the plan; the
 * bank still recording the result; else expected on the deduction day.
 */
export function installmentState(
    line: Pick<Line, 'status'>,
    salaryMoved: boolean,
): InstallmentState {
    if (COLLECTED.includes(line.status)) {
        return 'collected';
    }

    if (salaryMoved) {
        return 'salary_moved';
    }

    switch (line.status) {
        case 'failed':
        case 'retrying':
            return 'failed';
        case 'moved_to_end':
            return 'moved';
        case 'pending_bank_confirmation':
            return 'awaiting';
        default:
            return 'expected';
    }
}

/** «التفاصيل» (4176:79935): the day that matters for the state over what it means. */
export function detailLines(
    t: TFunction,
    line: Line,
    state: InstallmentState,
    locale: string,
): [string, string | null] {
    switch (state) {
        case 'failed':
            return [
                dayMonth(line.retry_on, locale),
                t('details.second_attempt'),
            ];
        case 'salary_moved':
            return [t('details.salary_moved'), t('details.bank_follows')];
        case 'moved':
            return line.moved_to === null
                ? [t('state.moved'), null]
                : [
                      t('details.installment_n', {
                          sequence: line.moved_to.sequence,
                      }),
                      monthName(line.moved_to.due_month, locale),
                  ];
        case 'collected':
            return [dayMonth(line.deducted_at ?? line.deduct_on, locale), null];
        case 'awaiting':
            return [dayMonth(line.deduct_on, locale), t('details.awaiting')];
        default:
            return [
                dayMonth(line.deduct_on, locale),
                t('details.deduction_day'),
            ];
    }
}
