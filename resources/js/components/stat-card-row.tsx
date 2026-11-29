import type { ComponentProps } from 'react';

import { StatCard } from '@/components/stat-card';
import { cn } from '@/lib/utils';

export type StatCardEntry = ComponentProps<typeof StatCard> & { id: string };

/**
 * The KPI strip at the top of a page (MW-1.0 / B-1.0 / A-1.0 "KPIs" frame): StatCards (KPI Card · Shell 470:393) in
 * equal columns, gap 16; four across at 1440 (257.5 each in the 1078 content), two below a 1040 px content width (rail and tablet), one below 480.
 */
export function StatCardRow({
    cards,
    className,
}: {
    cards: StatCardEntry[];
    className?: string;
}) {
    return (
        <div data-slot="stat-card-row" className={cn('@container', className)}>
            <div className="grid grid-cols-1 gap-4 @min-[30rem]:grid-cols-2 @min-[65rem]:grid-cols-4">
                {cards.map(({ id, ...card }) => (
                    <StatCard key={id} {...card} />
                ))}
            </div>
        </div>
    );
}
