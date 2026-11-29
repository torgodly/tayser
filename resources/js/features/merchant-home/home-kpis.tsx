import { useTranslation } from 'react-i18next';

import { Sparkline } from '@/components/sparkline';
import { StatCardRow, type StatCardEntry } from '@/components/stat-card-row';
import { formatAmountParts, formatDate, formatNumber } from '@/lib/format';

import type { HomeKpis, HomeSales } from './types';

const signed = (value: string, raw: number) => (raw > 0 ? `+${value}` : value);

/** «+12.4%»: one decimal, as the KPI's delta is drawn. */
const percent = (value: number, locale: string) =>
    `${formatNumber(value, locale, { maximumFractionDigits: 1 })}%`;

/**
 * The home KPI strip (MW-1.0 4103:40208): installment sales this month against last month, orders waiting for a reply
 * against this time yesterday, orders ready to hand over (ready today), and this month's installments. Each card
 * draws its own metric's series as a smooth sparkline (green, orange, blue, green). Without money rights (the seller,
 * 4113:24957) only the two order cards show.
 */
export function HomeKpiRow({
    kpis,
    sales,
    today,
}: {
    kpis: HomeKpis;
    sales: HomeSales | null;
    /** The store's today (YYYY-MM-DD), for «بالدينار · نوفمبر» and «عن أكتوبر». */
    today: string;
}) {
    const { t, i18n } = useTranslation('home');
    const locale = i18n.language;
    const month = (offset: number) =>
        formatDate(
            new Date(
                Date.UTC(
                    Number(today.slice(0, 4)),
                    Number(today.slice(5, 7)) - 1 + offset,
                    15,
                ),
            ).toISOString(),
            locale,
            { month: 'long' },
        );
    const cards: StatCardEntry[] = [];
    const waitingChange = kpis.new - kpis.new_yesterday;

    if (sales !== null && kpis.trend.sales !== null) {
        const current = sales.months.at(-1)?.amount ?? 0;
        const previous = sales.months.at(-2)?.amount ?? 0;
        const amount = formatAmountParts(current, locale);
        const change =
            previous === 0 ? null : ((current - previous) / previous) * 100;

        cards.push({
            id: 'sales',
            label: t('kpis.sales'),
            sub: t('kpis.sales_sub', { month: month(0) }),
            value: amount.whole,
            decimals: amount.decimals,
            delta:
                change === null
                    ? t('kpis.no_change')
                    : signed(percent(change, locale), change),
            tail: t('kpis.sales_tail', { month: month(-1) }),
            chart: <Sparkline values={kpis.trend.sales} />,
        });
    }

    cards.push(
        {
            id: 'new',
            label: t('kpis.new'),
            sub: t('kpis.new_sub'),
            value: formatNumber(kpis.new, locale),
            tone: 'warning',
            delta: signed(formatNumber(waitingChange, locale), waitingChange),
            tail: t('kpis.new_tail'),
            chart: <Sparkline values={kpis.trend.new} tone="warning" />,
        },
        {
            id: 'ready',
            label: t('kpis.ready'),
            sub: t('kpis.ready_sub'),
            value: formatNumber(kpis.ready, locale),
            tone: 'info',
            delta: formatNumber(kpis.ready_today, locale),
            tail: t('kpis.ready_tail'),
            chart: <Sparkline values={kpis.trend.ready} tone="info" />,
        },
    );

    if (kpis.installments !== null && kpis.trend.installments !== null) {
        const amount = formatAmountParts(kpis.installments.amount, locale);
        cards.push({
            id: 'installments',
            label: t('kpis.installments'),
            sub: t('kpis.installments_sub'),
            value: amount.whole,
            decimals: amount.decimals,
            chart: <Sparkline values={kpis.trend.installments} />,
        });
    }

    return <StatCardRow cards={cards} label={t('kpis.label')} />;
}
