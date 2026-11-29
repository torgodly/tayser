import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export type SummaryEntry = {
    id: string;
    label: string;
    value: ReactNode;
    /** Brand value (a status or a date to note, e.g. «جاهز للتسليم»). */
    emphasis?: boolean;
};

/**
 * The «Details» box of the result windows and panels (4132:41953): Background/Subtle, radius 20, p16, rows gap 12;
 * each row has the Body/MD/Regular secondary label at the start and the Body/MD/Medium value at the end.
 */
export function SummaryList({
    entries,
    className,
}: {
    entries: SummaryEntry[];
    className?: string;
}) {
    return (
        <dl
            data-slot="summary-list"
            className={cn(
                'flex flex-col gap-3 rounded-2xl bg-subtle p-4 text-sm',
                className,
            )}
        >
            {entries.map((entry) => (
                <div
                    key={entry.id}
                    className="flex items-center justify-between gap-4"
                >
                    <dt className="text-foreground-secondary">{entry.label}</dt>
                    <dd
                        className={cn(
                            'min-w-0 truncate font-medium',
                            entry.emphasis === true
                                ? 'text-brand-subtle-foreground'
                                : 'text-foreground',
                        )}
                    >
                        {entry.value}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
