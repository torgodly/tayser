import { HourglassIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList, type SummaryEntry } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import { formatList, formatMoney, formatNumber } from '@/lib/format';

import { dayMonth } from './installment-text';
import type { AwaitingBank } from './types';

/**
 * «بانتظار المصرف» (MW-6.4 4176:85469): a bank on the manual file deducts first and records the results within
 * three working days. Per bank: its name, the installments still waiting and their total, and the day the results
 * are expected by. «العودة إلى الأقساط» closes the window.
 */
export function AwaitingDialog({
    banks,
    onClose,
}: {
    banks: AwaitingBank[];
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('installments');
    const entries = banks.flatMap((bank): SummaryEntry[] => [
        {
            id: `${bank.bank}-bank`,
            label: t('awaiting.bank'),
            value: bank.bank,
        },
        {
            id: `${bank.bank}-pending`,
            label: t('awaiting.pending'),
            value: t('awaiting.pending_value', {
                count: formatNumber(bank.count, i18n.language),
                amount: formatMoney(bank.amount, i18n.language),
            }),
        },
        ...(bank.expected_by === null
            ? []
            : [
                  {
                      id: `${bank.bank}-by`,
                      label: t('awaiting.expected_by'),
                      value: dayMonth(bank.expected_by, i18n.language),
                      emphasis: true,
                  },
              ]),
    ]);

    return (
        <ResultDialog
            title={t('awaiting.title')}
            open
            onOpenChange={(open) => !open && onClose()}
            focusStep
            actions={
                <Button size="xl" onClick={onClose}>
                    {t('awaiting.action')}
                </Button>
            }
        >
            <ResultPanel
                icon={HourglassIcon}
                tone="info"
                title={t('awaiting.heading')}
                description={t('awaiting.description', {
                    bank: formatList(
                        banks.map((bank) => bank.bank),
                        i18n.language,
                    ),
                })}
            />
            <SummaryList entries={entries} />
        </ResultDialog>
    );
}
