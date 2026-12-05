import {
    Invoice01Icon,
    Mail01Icon,
    Menu01Icon,
    PackageIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { FocusCard } from '@/components/focus-card';
import { formatAmount } from '@/lib/format';

import { dayMonth } from './installment-text';
import type { TransfersPayload } from './types';

/**
 * The MW-6.3 KPI strip (4176:81931, reading order): «التحويل القادم» (expected on), «هذا العام», «آخر تحويل» (the day
 * it arrived) and «متوسط الشهر» (the last three transfers), in whole dinars.
 */
export function TransferKpis({
    summary,
}: {
    summary: TransfersPayload['summary'];
}) {
    const { t, i18n } = useTranslation('installments');
    const dinars = (dirham: number) =>
        formatAmount(dirham, i18n.language, { decimals: 0 });
    const next = summary.next_transfer;
    const last = summary.last_transfer;
    const cards = [
        {
            id: 'next',
            icon: Mail01Icon,
            tone: 'info',
            value: dinars(next.amount),
            sub:
                next.expected_on === null
                    ? t('transfers.kpis.next_sub_unknown')
                    : t('transfers.kpis.next_sub', {
                          day: dayMonth(next.expected_on, i18n.language),
                      }),
        },
        {
            id: 'this_year',
            icon: Invoice01Icon,
            tone: 'warning',
            value: dinars(summary.this_year),
            sub: t('transfers.kpis.this_year_sub'),
        },
        {
            id: 'last',
            icon: PackageIcon,
            tone: undefined,
            value: dinars(last?.amount ?? 0),
            sub:
                last?.received_at == null
                    ? t('transfers.kpis.last_none')
                    : dayMonth(last.received_at, i18n.language),
        },
        {
            id: 'average',
            icon: Menu01Icon,
            tone: undefined,
            value: dinars(summary.monthly_average),
            sub: t('transfers.kpis.average_sub'),
        },
    ] as const;

    return (
        <div
            role="group"
            aria-label={t('transfers.kpis.label')}
            className="grid grid-cols-2 gap-3 xl:grid-cols-4"
        >
            {cards.map((card) => (
                <FocusCard
                    key={card.id}
                    icon={card.icon}
                    tone={card.tone}
                    label={t(`transfers.kpis.${card.id}`)}
                    value={card.value}
                    sub={card.sub}
                />
            ))}
        </div>
    );
}
