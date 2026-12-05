import {
    Invoice01Icon,
    Mail01Icon,
    Menu01Icon,
    PackageIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { FocusCard } from '@/components/focus-card';
import { formatNumber, toWholeDinars } from '@/lib/format';

import type { DriversPageProps } from './types';

/**
 * The MW-4.4 KPI strip (4158:67962) in Figma's reading order: «نشطون» (assignable; filters the active), «كاش بعهدتهم»
 * (whole dinars not yet handed to a branch), «موقوفون» (filters the suspended) and «معهم طلبات الآن» (on the road).
 */
export function DriversKpis({
    counts,
    status,
    onStatus,
}: {
    counts: DriversPageProps['counts'];
    status: 'active' | 'suspended' | null;
    onStatus: (status: 'active' | 'suspended' | null) => void;
}) {
    const { t, i18n } = useTranslation('drivers');
    const number = (value: number) => formatNumber(value, i18n.language);
    const toggle = (value: 'active' | 'suspended') => () =>
        onStatus(status === value ? null : value);

    return (
        <div
            role="group"
            aria-label={t('kpis.label')}
            className="grid grid-cols-2 gap-3 xl:grid-cols-4"
        >
            <FocusCard
                icon={Mail01Icon}
                tone="info"
                label={t('kpis.active')}
                value={number(counts.active)}
                sub={t('kpis.active_sub')}
                selected={status === 'active'}
                frameOnly
                onSelect={toggle('active')}
            />
            <FocusCard
                icon={Invoice01Icon}
                tone="warning"
                label={t('kpis.cash')}
                value={number(toWholeDinars(counts.cash_in_custody_amount))}
                sub={t('kpis.cash_sub')}
            />
            <FocusCard
                icon={PackageIcon}
                label={t('kpis.suspended')}
                value={number(counts.suspended)}
                sub={t('kpis.suspended_sub')}
                selected={status === 'suspended'}
                frameOnly
                onSelect={toggle('suspended')}
            />
            <FocusCard
                icon={Menu01Icon}
                label={t('kpis.with_orders')}
                value={number(counts.with_orders)}
                sub={t('kpis.with_orders_sub')}
            />
        </div>
    );
}
