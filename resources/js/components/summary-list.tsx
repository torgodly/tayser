import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export type SummaryEntry = {
    id: string;
    label: string;
    value: ReactNode;
    /** Brand value (a status or a date to note, e.g. «جاهز للتسليم»). */
    emphasis?: boolean;
    /**
     * A value that warns («لم يُعيَّن بعد», Text/Warning), reports a failure or debt («لم تُرسل», Text/Danger) or a
     * change to note («نوفمبر 2027 · بدلاً من أكتوبر», Text/Info).
     */
    tone?: 'warning' | 'danger' | 'info';
};

/**
 * The «Details» box of the result windows and panels (4132:41953): Background/Subtle, radius 20, p16, rows gap 12;
 * each row has the Body/MD/Regular secondary label at the start and the Body/MD/Medium value at the end.
 */
export function SummaryList({
    entries,
    divided = false,
    cells = false,
    className,
}: {
    entries: SummaryEntry[];
    /** Rows separated by Border/Subtle lines, py12 (MW-1.2 «إلغاء الطلب · تأكيد» 4132:41966). */
    divided?: boolean;
    /**
     * List Cell rows on the window's surface (MW-3.2 decision windows, 4148:56632): px16 py12, a Border/Subtle line
     * under every row including the last, the label in Body/LG/Medium and the value in Body/MD/Medium.
     */
    cells?: boolean;
    className?: string;
}) {
    return (
        <dl
            data-slot="summary-list"
            className={cn(
                'flex flex-col text-sm',
                cells
                    ? ''
                    : divided
                      ? 'divide-y divide-border-subtle rounded-2xl bg-subtle px-4 py-1'
                      : 'gap-3 rounded-2xl bg-subtle p-4',
                className,
            )}
        >
            {entries.map((entry) => (
                <div
                    key={entry.id}
                    className={cn(
                        'flex items-center justify-between gap-4',
                        divided && 'py-3',
                        cells &&
                            'min-h-12.75 border-b border-border-subtle px-4 py-3',
                    )}
                >
                    <dt
                        className={
                            cells
                                ? 'text-base font-medium text-foreground'
                                : 'text-foreground-secondary'
                        }
                    >
                        {entry.label}
                    </dt>
                    <dd
                        className={cn(
                            'min-w-0 truncate font-medium',
                            entry.tone === 'warning'
                                ? 'text-warning-subtle-foreground'
                                : entry.tone === 'danger'
                                  ? 'text-destructive-subtle-foreground'
                                  : entry.tone === 'info'
                                    ? 'text-info-subtle-foreground'
                                    : entry.emphasis === true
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
