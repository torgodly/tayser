import { useTranslation } from 'react-i18next';

import { BarChart } from '@/components/chart';
import { formatNumber, formatShortMonth, toWholeDinars } from '@/lib/format';
import merchant from '@/routes/merchant';

import { HomeCard } from './home-card';
import type { HomeSales } from './types';

/**
 * «مبيعات التقسيط» (MW-1.0 4103:40219): the last 12 months of installment sales at the store's price, in dinars, the
 * current month highlighted with its value in a static pill; three-letter months so twelve fit at 1024; «التقارير»
 * opens the reports. Screen readers get the values as a table (BarChart).
 */
export function HomeSalesChart({ sales }: { sales: HomeSales }) {
    const { t, i18n } = useTranslation('home');
    const locale = i18n.language;
    const data = sales.months.map((month) => ({
        label: formatShortMonth(month.month, locale),
        value: toWholeDinars(month.amount),
    }));

    return (
        <HomeCard
            title={t('chart.title')}
            sub={t('chart.sub')}
            link={{ label: t('chart.link'), href: merchant.reports.url() }}
        >
            <BarChart
                label={t('chart.label')}
                data={data}
                highlightIndex={data.length - 1}
                height={210}
                labelHighlight
                grid="solid"
                format={(value) => formatNumber(value, locale)}
            />
        </HomeCard>
    );
}
