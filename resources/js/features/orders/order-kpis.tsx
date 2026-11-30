import {
    Invoice01Icon,
    Mail01Icon,
    Menu01Icon,
    PackageIcon,
} from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { FocusCard } from '@/components/focus-card';
import { Skeleton } from '@/components/ui/skeleton';
import { formatNumber } from '@/lib/format';

import type { OrderCounts, OrderTab } from './types';

/**
 * In Figma's reading order (4147:60900, RTL): «جديدة» at the inline start (right), then «مسلّمة», «قيد التجهيز» and
 * «جاهزة» at the inline end. Figma lists the layers from the left, so its layer order is the reverse of this one.
 */
const cards = [
    { tab: 'new', count: 'new', icon: Mail01Icon, tone: 'info' },
    {
        tab: 'delivered',
        count: 'delivered_this_month',
        icon: Invoice01Icon,
        tone: 'warning',
    },
    {
        tab: 'preparing',
        count: 'preparing',
        icon: PackageIcon,
        tone: undefined,
    },
    { tab: 'ready', count: 'ready', icon: Menu01Icon, tone: undefined },
] as const;

/**
 * The MW-3.0 KPI strip (4147:60900): four focus cards that double as the list's tabs: new (waiting for a reply),
 * delivered this month, in preparation (accepted) and ready for the pickup code. Pressing the selected card shows
 * every order again. The counts are deferred; skeleton cards hold their place.
 */
export function OrderKpis({
    counts,
    tab,
    onTab,
}: {
    counts: OrderCounts | undefined;
    tab: OrderTab | null;
    onTab: (tab: OrderTab | null) => void;
}) {
    const { t, i18n } = useTranslation('orders');
    // The pressed card shows selected at once, while its list loads (4234:68423); the URL's tab takes over after.
    const [pending, setPending] = useState<{
        from: OrderTab | null;
        to: OrderTab | null;
    } | null>(null);
    const shown = pending !== null && pending.from === tab ? pending.to : tab;

    if (pending !== null && pending.from !== tab) {
        setPending(null);
    }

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
                        value={formatNumber(counts[card.count], i18n.language)}
                        sub={t(`kpis.${card.tab}_sub`)}
                        selected={shown === card.tab}
                        frameOnly
                        onSelect={() => {
                            const next = shown === card.tab ? null : card.tab;
                            setPending({ from: tab, to: next });
                            onTab(next);
                        }}
                    />
                ),
            )}
        </div>
    );
}
