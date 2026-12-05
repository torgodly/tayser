import type { TFunction } from 'i18next';
import { useTranslation } from 'react-i18next';

import { formatNumber } from '@/lib/format';

import { installmentState, type InstallmentState } from './installment-state';
import { dayMonth, monthName } from './installment-text';
import { LineCell, LineGroup } from './line-cell';
import type { PlanDetails } from './types';

type Line = PlanDetails['installments'][number];

const tones = {
    collected: 'success',
    failed: 'warning',
    moved: 'warning',
    salary_moved: 'neutral',
    awaiting: 'neutral',
    expected: 'neutral',
} as const satisfies Record<InstallmentState, string>;

/** A line's second row (4176:82935): «محصّل · 22 أكتوبر», «فشلت المحاولتان · نُقل إلى نوفمبر 2027», «قادم · 22 ديسمبر». */
function lineSub(
    t: TFunction,
    line: Line,
    salaryMoved: boolean,
    locale: string,
): string {
    const state = installmentState(line, false);

    if (state === 'expected' && salaryMoved) {
        return t('plan.line_sub.salary_moved');
    }

    if (state === 'expected' && line.moved_from) {
        return t('plan.line_sub.moved_in');
    }

    return t(`plan.line_sub.${state}`, {
        day: dayMonth(
            state === 'collected'
                ? (line.deducted_at ?? line.deduct_on)
                : state === 'failed'
                  ? line.retry_on
                  : line.deduct_on,
            locale,
        ),
        month:
            line.moved_to === null
                ? ''
                : monthName(line.moved_to.due_month, locale),
    });
}

/**
 * «جدول الأقساط · 13» (4176:82935): every installment of the plan in order, including one moved to the end. The
 * focused installment's line is marked as current for assistive technology.
 */
export function PlanSchedule({ plan }: { plan: PlanDetails }) {
    const { t, i18n } = useTranslation('installments');
    const number = (value: number) => formatNumber(value, i18n.language);

    return (
        <LineGroup
            title={t('plan.schedule', {
                count: number(plan.installments.length),
            })}
        >
            {plan.installments.map((line) => {
                return (
                    <LineCell
                        key={line.public_id}
                        title={t(
                            line.moved_from
                                ? 'plan.line_moved_in'
                                : 'plan.line',
                            {
                                month: monthName(line.due_month, i18n.language),
                                sequence: number(line.sequence),
                                of: number(line.of),
                            },
                        )}
                        sub={lineSub(t, line, plan.salary_moved, i18n.language)}
                        dirham={line.amount}
                        tone={tones[installmentState(line, false)]}
                        current={line.public_id === plan.focus}
                    />
                );
            })}
        </LineGroup>
    );
}
