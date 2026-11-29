import {
    Invoice01Icon,
    Mail01Icon,
    Menu01Icon,
    PackageIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { FocusCard } from '@/components/focus-card';
import { formatNumber } from '@/lib/format';

import type { SalesPageProps } from './types';

/**
 * «جلسات البيع اليوم» focus cards (MW-1.2 4103:43817): today's sales at the branch, confirmed by the customer, waiting
 * for the customer, and expired.
 */
export function SalesKpis({
    counts,
    branch,
}: {
    counts: SalesPageProps['counts'];
    branch: string;
}) {
    const { t, i18n } = useTranslation('sales');
    const number = (value: number) => formatNumber(value, i18n.language);

    return (
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <FocusCard
                icon={Mail01Icon}
                tone="info"
                label={t('kpis.today')}
                value={number(counts.today)}
                sub={branch}
            />
            <FocusCard
                icon={Invoice01Icon}
                tone="warning"
                label={t('kpis.confirmed')}
                value={number(counts.confirmed)}
                sub={t('kpis.confirmed_sub')}
            />
            <FocusCard
                icon={PackageIcon}
                label={t('kpis.awaiting')}
                value={number(counts.awaiting_customer)}
                sub={t('kpis.awaiting_sub')}
            />
            <FocusCard
                icon={Menu01Icon}
                label={t('kpis.expired')}
                value={number(counts.expired)}
                sub={t('kpis.expired_sub')}
            />
        </div>
    );
}
