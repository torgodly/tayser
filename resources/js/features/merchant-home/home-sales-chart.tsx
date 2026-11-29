import { useTranslation } from 'react-i18next';

import { BarChart } from '@/components/chart';
import { formatDate, formatNumber, toWholeDinars } from '@/lib/format';
import merchant from '@/routes/merchant';

import { HomeCard } from './home-card';
import type { HomeSales } from './types';

/**
 * «مبيعات التقسيط» (MW-1.0 4103:40219): the last 12 months of installment sales at the store's price, in dinars, the
 * current month highlighted; «التقارير» opens the reports.
 */
export function HomeSalesChart({ sales }: { sales: HomeSales }) {
    const { t, i18n } = useTranslation('home');
    const locale = i18n.language;
    const data = sales.months.map((month) => ({
        label: formatDate(`${month.month}-01`, locale, { month: 'short' }),
        value: toWholeDinars(month.amount),
    }));

    return (
        <HomeCard
            title={t('chart.title')}
            sub={t('chart.sub')}
            link={{ label: t('chart.link'), href: merchant.reports.url() }}
            className="flex-1"
        >
            <BarChart
                label={t('chart.label')}
                data={data}
                highlightIndex={data.length - 1}
                height={210}
                format={(value) => formatNumber(value, locale)}
            />
        </HomeCard>
    );
}
