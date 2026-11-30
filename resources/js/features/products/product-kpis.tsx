import {
    Cancel01Icon,
    HourglassIcon,
    Menu01Icon,
    PackageIcon,
    ViewIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { FocusCard } from '@/components/focus-card';
import { Skeleton } from '@/components/ui/skeleton';
import { formatDate, formatNumber } from '@/lib/format';

import type { ProductCounts, ProductTab } from './types';

/**
 * In Figma's reading order (4103:41330, RTL): «منشورة» at the inline start (right) to «الكل» at the inline end (left).
 * Figma lists layers by x from the left, so its layer order is the reverse of the DOM order an RTL grid needs.
 */
const cards = [
    { tab: 'published', icon: ViewIcon, tone: undefined },
    { tab: 'running_low', icon: PackageIcon, tone: 'warning' },
    { tab: 'cash_only', icon: Cancel01Icon, tone: 'danger' },
    { tab: 'drafts', icon: HourglassIcon, tone: 'info' },
    { tab: 'all', icon: Menu01Icon, tone: undefined },
] as const;

/**
 * Five in one row from 1360 px, as in Figma's 1440 frame (narrower, «غير متاحة للتقسيط» would be cut); below that
 * the cards wrap three to a row (3 + 2 at 768–1359, each row's cards growing to fill it), and two to a row on phones.
 */
const strip =
    'flex flex-wrap gap-3 *:min-w-0 *:grow *:basis-[calc((100%-0.75rem)/2)] md:max-[1359px]:*:basis-[calc((100%-1.5rem)/3)] min-[1360px]:*:basis-0';

/**
 * The MW-2.0 KPI strip (4103:41330), five focus cards that double as the list's tabs: all (with the refresh time),
 * drafts, not on installments (cash only, value in Text/Danger), running low (fewer than 3) and published (of all).
 * The counts are deferred; skeleton cards hold their place.
 */
export function ProductKpis({
    counts,
    tab,
    onTab,
}: {
    counts: ProductCounts | undefined;
    tab: ProductTab;
    onTab: (tab: ProductTab) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const number = (value: number) => formatNumber(value, i18n.language);

    if (counts === undefined) {
        return (
            <div className={strip}>
                {cards.map((card) => (
                    <Skeleton key={card.tab} className="h-28 rounded-[14px]" />
                ))}
            </div>
        );
    }

    const subs: Record<(typeof cards)[number]['tab'], string> = {
        all: t('kpis.all_sub', {
            time: formatDate(counts.refreshed_at, i18n.language, {
                timeStyle: 'short',
            }),
        }),
        drafts: t('kpis.drafts_sub'),
        cash_only: t('kpis.cash_only_sub'),
        running_low: t('kpis.running_low_sub'),
        published: t('kpis.published_sub', {
            count: counts.all,
            total: number(counts.all),
        }),
    };

    return (
        <div className={strip}>
            {cards.map((card) => (
                <FocusCard
                    key={card.tab}
                    icon={card.icon}
                    tone={card.tone}
                    label={t(`kpis.${card.tab}`)}
                    value={number(counts[card.tab])}
                    valueTone={
                        card.tab === 'cash_only' && counts.cash_only > 0
                            ? 'danger'
                            : undefined
                    }
                    sub={subs[card.tab]}
                    selected={tab === card.tab}
                    onSelect={() => onTab(card.tab)}
                />
            ))}
        </div>
    );
}
