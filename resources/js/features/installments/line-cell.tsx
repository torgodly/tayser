import { Invoice03Icon } from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';

import { MoneyText } from '@/components/money-text';
import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

const amountTones = {
    success: 'text-success-subtle-foreground',
    warning: 'text-warning-subtle-foreground',
    neutral: 'text-foreground',
} as const;

/**
 * One installment as a List Cell in the panels' grouped lists (MW-6.2 «جدول الأقساط» 4176:82935, MW-6.3 «الأقساط»
 * 4176:84340): px16 py12, gap 12, Border/Subtle under it; a 40 px round tile with the 20 px invoice-03 glyph, the
 * title (Body/LG/Medium) over a Body/SM tertiary line, and the amount (Body/MD/Medium) at the inline end in the
 * line's tone.
 */
export function LineCell({
    title,
    sub,
    dirham,
    tone = 'neutral',
    current = false,
}: {
    title: ReactNode;
    sub: string;
    dirham: number;
    tone?: keyof typeof amountTones;
    /** The installment the panel was opened for. */
    current?: boolean;
}) {
    return (
        <li
            aria-current={current ? 'true' : undefined}
            className="flex items-center gap-3 border-b border-border-subtle px-4 py-3"
        >
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-subtle text-icon">
                <Icon icon={Invoice03Icon} size="md" />
            </span>
            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                <span className="truncate text-base font-medium text-foreground">
                    {title}
                </span>
                <span className="truncate text-xs text-muted-foreground">
                    {sub}
                </span>
            </span>
            <MoneyText
                dirham={dirham}
                className={cn(
                    'shrink-0 text-sm font-medium',
                    amountTones[tone],
                )}
            />
        </li>
    );
}

/** The grouped list the cells sit in (Background/Subtle, radius 20, py4), under its Heading/SM title (pt16 pb8). */
export function LineGroup({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <section className="flex flex-col">
            <h3 className="pt-4 pb-2 text-lg font-bold text-foreground">
                {title}
            </h3>
            <ul className="flex flex-col rounded-2xl bg-subtle py-1">
                {children}
            </ul>
        </section>
    );
}
