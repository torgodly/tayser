import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

type PageTitleProps = {
    title: string;
    period?: string;
    tools?: ReactNode;
    className?: string;
};

/**
 * Page Title · Shell (470:322): a lighter in-content title row, 44 high, gap 6: Heading/XL 30/40 title at the inline
 * start, an optional period chip (Chip · Shell 468:214: Shell/Card-Border, radius 7, px10, py3, Body/SM/Medium), and
 * 32 px tools (Icon Buttons) at the inline end.
 */
export function PageTitle({ title, period, tools, className }: PageTitleProps) {
    return (
        <div
            data-slot="page-title"
            className={cn(
                'flex min-h-11 flex-wrap items-center gap-1.5',
                className,
            )}
        >
            <h2 className="text-3xl font-bold text-foreground">{title}</h2>
            {period !== undefined && (
                <span className="rounded-[7px] border border-shell-card-border px-2.5 py-[3px] text-xs font-medium text-foreground-secondary">
                    {period}
                </span>
            )}
            <span className="flex-1" />
            {tools !== undefined && (
                <div className="flex items-center gap-1.5">{tools}</div>
            )}
        </div>
    );
}
