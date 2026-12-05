import {
    Invoice01Icon,
    Mail01Icon,
    Menu01Icon,
    PackageIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { FocusCard } from '@/components/focus-card';
import { Skeleton } from '@/components/ui/skeleton';
import { formatNumber } from '@/lib/format';

import type { DeliveryCounts, DeliveryTab } from './types';

/**
 * In Figma's reading order (4158:66982, RTL): «بانتظار سائق» at the inline start (right), then «بانتظار الكاش», «مع
 * السائقين» and «في الفرع» at the inline end. Figma lists the layers from the left, the reverse of this order.
 */
const cards = [
    { tab: 'awaiting_driver', icon: Mail01Icon, tone: 'info' },
    { tab: 'awaiting_cash', icon: Invoice01Icon, tone: 'warning' },
    { tab: 'with_driver', icon: PackageIcon, tone: undefined },
    { tab: 'in_branch', icon: Menu01Icon, tone: undefined },
] as const;

/**
 * The MW-4.0 KPI strip (4158:66982): four focus cards that double as the board's tabs; pressing the selected card
 * shows every order again. The counts are deferred; skeleton cards hold their place (4234:79389).
 */
export function DeliveryKpis({
    counts,
    tab,
    onTab,
}: {
    counts: DeliveryCounts | undefined;
    tab: DeliveryTab | null;
    onTab: (tab: DeliveryTab | null) => void;
}) {
    const { t, i18n } = useTranslation('delivery');

    return (
        <div
            role="group"
            aria-label={t('kpis.label')}
            className="grid grid-cols-2 gap-3 xl:grid-cols-4"
        >
            {cards.map((card) =>
                counts === undefined ? (
                    <Skeleton key={card.tab} className="h-28 rounded-[14px]" />
                ) : (
                    <FocusCard
                        key={card.tab}
                        icon={card.icon}
                        tone={card.tone}
                        label={t(`kpis.${card.tab}`)}
                        value={formatNumber(counts[card.tab], i18n.language)}
                        sub={t(`kpis.${card.tab}_sub`)}
                        selected={tab === card.tab}
                        onSelect={() =>
                            onTab(tab === card.tab ? null : card.tab)
                        }
                    />
                ),
            )}
        </div>
    );
}
