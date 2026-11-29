import type { ComponentProps } from 'react';

import { StatCard } from '@/components/stat-card';
import { cn } from '@/lib/utils';

export type StatCardEntry = ComponentProps<typeof StatCard> & { id: string };

const wideColumns = {
    2: '@min-[65rem]:grid-cols-2',
    3: '@min-[65rem]:grid-cols-3',
    4: '@min-[65rem]:grid-cols-4',
} as const;

/**
 * The KPI strip at the top of a page (MW-1.0 / B-1.0 / A-1.0 "KPIs" frame): StatCards (KPI Card · Shell 470:393) in
 * equal columns, gap 16; four across at 1440 (257.5 each in the 1078 content), two below a 1040 px content width (rail and tablet), one below 480.
 * Fewer cards share the width (MW-1.0 «البائع»: two half-width cards).
 */
export function StatCardRow({
    cards,
    label,
    className,
}: {
    cards: StatCardEntry[];
    /** Names the strip as a section with a visually hidden h2, so the cards' h3 titles sit under it. */
    label?: string;
    className?: string;
}) {
    const columns = Math.min(Math.max(cards.length, 2), 4) as 2 | 3 | 4;

    return (
        <div
            data-slot="stat-card-row"
            role={label === undefined ? undefined : 'region'}
            aria-label={label}
            className={cn('@container', className)}
        >
            {label !== undefined && <h2 className="sr-only">{label}</h2>}
            <div
                className={cn(
                    'grid grid-cols-1 gap-4 @min-[30rem]:grid-cols-2',
                    wideColumns[columns],
                )}
            >
                {cards.map(({ id, ...card }) => (
                    <StatCard key={id} {...card} />
                ))}
            </div>
        </div>
    );
}
