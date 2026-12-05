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

import type { ReplacementCounts, ReplacementTab } from './types';

/**
 * In Figma's reading order (MW-5.0, RTL): «جديدة» at the inline start (right), then «تم الاستبدال», «قيد الفحص» and
 * «مرفوضة» at the inline end.
 */
const cards = [
    { tab: 'new', icon: Mail01Icon, tone: 'info' },
    { tab: 'replaced', icon: Invoice01Icon, tone: 'warning' },
    { tab: 'inspecting', icon: PackageIcon, tone: undefined },
    { tab: 'rejected', icon: Menu01Icon, tone: undefined },
] as const;

/**
 * The MW-5.0 KPI strip: four focus cards that double as the list's tabs (new, replaced this month, in inspection,
 * rejected this month). Pressing the selected card shows every request again. The counts are deferred; skeleton cards
 * hold their place.
 */
export function ReplacementKpis({
    counts,
    tab,
    onTab,
}: {
    counts: ReplacementCounts | undefined;
    tab: ReplacementTab | null;
    onTab: (tab: ReplacementTab | null) => void;
}) {
    const { t, i18n } = useTranslation('replacements');
    const [pending, setPending] = useState<{
        from: ReplacementTab | null;
        to: ReplacementTab | null;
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
                        value={formatNumber(counts[card.tab], i18n.language)}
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
