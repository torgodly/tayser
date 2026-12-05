import { AlertCircleIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import { formatMoney, formatNumber } from '@/lib/format';

import { dayMonth, firstName, monthName, nextMonth } from './installment-text';
import type { InstallmentRow } from './types';

/**
 * «فشل خصم قسط» (MW-6.4 4176:84571): the bank could not deduct the installment; the customer was told and the bank
 * retries on its second-attempt day; if that fails too the installment moves to the month after the plan's last. No
 * action is needed; «عرض أقساط الزبون» opens the plan.
 */
export function FailureDialog({
    row,
    onClose,
    onPlan,
}: {
    row: InstallmentRow;
    onClose: () => void;
    onPlan: () => void;
}) {
    const { t, i18n } = useTranslation('installments');

    return (
        <ResultDialog
            title={t('failure.title')}
            open
            onOpenChange={(open) => !open && onClose()}
            focusStep
            actions={
                <Button size="xl" onClick={onPlan}>
                    {t('failure.action')}
                </Button>
            }
        >
            <ResultPanel
                icon={AlertCircleIcon}
                tone="warning"
                title={t('failure.heading', {
                    name: firstName(row.customer),
                })}
                description={t('failure.description')}
            />
            <SummaryList
                entries={[
                    {
                        id: 'installment',
                        label: t('failure.installment'),
                        value: t('failure.installment_value', {
                            sequence: formatNumber(row.sequence, i18n.language),
                            of: formatNumber(row.of, i18n.language),
                            amount: formatMoney(row.amount, i18n.language),
                        }),
                    },
                    {
                        id: 'retry',
                        label: t('failure.second_attempt'),
                        value: dayMonth(row.retry_on, i18n.language),
                    },
                    {
                        id: 'if_fails',
                        label: t('failure.if_fails'),
                        value: t('failure.moves_to', {
                            month: monthName(
                                nextMonth(row.plan_last_month),
                                i18n.language,
                            ),
                        }),
                        emphasis: true,
                    },
                ]}
            />
        </ResultDialog>
    );
}
