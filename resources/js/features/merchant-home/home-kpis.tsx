import { useTranslation } from 'react-i18next';

import { Sparkline } from '@/components/sparkline';
import { StatCardRow, type StatCardEntry } from '@/components/stat-card-row';
import {
    formatAmountParts,
    formatDate,
    formatNumber,
    formatPercent,
} from '@/lib/format';

import type { HomeKpis, HomeSales } from './types';

const signed = (value: string, raw: number) => (raw > 0 ? `+${value}` : value);

/**
 * The home KPI strip (MW-1.0 4103:40208): installment sales this month against last month, new orders against
 * yesterday, orders ready to hand over (ready today), and this month's installments. Without money rights (the
 * seller) only the two order cards show; sparklines draw only from real series.
 */
export function HomeKpiRow({
    kpis,
    sales,
}: {
    kpis: HomeKpis;
    sales: HomeSales | null;
}) {
    const { t, i18n } = useTranslation('home');
    const locale = i18n.language;
    const daily = sales?.daily_orders ?? [];
    const today = daily.at(-1) ?? 0;
    const yesterday = daily.at(-2) ?? 0;
    const cards: StatCardEntry[] = [];

    if (sales !== null) {
        const current = sales.months.at(-1);
        const previous = sales.months.at(-2);
        const amount = formatAmountParts(current?.amount ?? 0, locale);
        const change =
            previous === undefined ||
            previous.amount === 0 ||
            current === undefined
                ? null
                : ((current.amount - previous.amount) / previous.amount) * 100;
        const monthName = (month: string | undefined) =>
            month === undefined
                ? ''
                : formatDate(`${month}-01`, locale, { month: 'long' });

        cards.push({
            id: 'sales',
            label: t('kpis.sales'),
            sub: t('kpis.sales_sub', { month: monthName(current?.month) }),
            value: amount.whole,
            decimals: amount.decimals,
            delta:
                change === null
                    ? undefined
                    : signed(formatPercent(change, locale), change),
            tail:
                change === null
                    ? undefined
                    : t('kpis.sales_tail', {
                          month: monthName(previous?.month),
                      }),
            chart: (
                <Sparkline values={sales.months.map((month) => month.amount)} />
            ),
        });
    }

    cards.push(
        {
            id: 'new',
            label: t('kpis.new'),
            sub: t('kpis.new_sub'),
            value: formatNumber(kpis.new, locale),
            tone: 'warning',
            delta:
                sales === null
                    ? undefined
                    : signed(
                          formatNumber(today - yesterday, locale),
                          today - yesterday,
                      ),
            tail: sales === null ? undefined : t('kpis.new_tail'),
            chart:
                daily.length > 1 ? (
                    <Sparkline values={daily} tone="warning" />
                ) : undefined,
        },
        {
            id: 'ready',
            label: t('kpis.ready'),
            sub: t('kpis.ready_sub'),
            value: formatNumber(kpis.ready, locale),
            tone: 'info',
            delta: formatNumber(kpis.ready_today, locale),
            tail: t('kpis.ready_tail'),
        },
    );

    if (kpis.installments !== null) {
        const amount = formatAmountParts(kpis.installments.amount, locale);
        cards.push({
            id: 'installments',
            label: t('kpis.installments'),
            sub: t('kpis.installments_sub'),
            value: amount.whole,
            decimals: amount.decimals,
        });
    }

    return <StatCardRow cards={cards} />;
}
