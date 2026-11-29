import type { ReactNode } from 'react';

import { Icon, type IconProps } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

const toneDots = {
    brand: 'bg-primary',
    warning: 'bg-warning',
    info: 'bg-info',
    danger: 'bg-destructive',
} as const;

type FocusCardProps = {
    label: string;
    value: string;
    sub?: ReactNode;
    icon: IconProps['icon'];
    /** The 8 px tone dot at the inline end of the top row (cards that need attention). */
    tone?: keyof typeof toneDots;
    className?: string;
};

/**
 * Focus card (list pages' KPI strip, e.g. MW-1.2 4132:41719): Shell/Card, radius 14, px16 py14, gap 4; the top row
 * holds the 18 px icon and Body/MD/Medium label at the start and an optional tone dot at the end; a Heading/LG value
 * and a Body/SM/Regular tertiary line.
 */
export function FocusCard({
    label,
    value,
    sub,
    icon,
    tone,
    className,
}: FocusCardProps) {
    return (
        <article
            data-slot="focus-card"
            className={cn(
                'flex min-w-0 flex-col gap-1 rounded-[14px] border border-shell-card-border bg-shell-card px-4 py-3.5',
                className,
            )}
        >
            <div className="flex items-center gap-2">
                <Icon icon={icon} size={18} className="text-icon-secondary" />
                <h3 className="flex-1 truncate text-sm font-medium text-foreground-secondary">
                    {label}
                </h3>
                {tone !== undefined && (
                    <span
                        aria-hidden="true"
                        className={cn('size-2 rounded-full', toneDots[tone])}
                    />
                )}
            </div>
            <p className="text-2xl font-bold text-foreground tabular-nums">
                <bdi>{value}</bdi>
            </p>
            {sub !== undefined && (
                <p className="truncate text-xs text-muted-foreground">{sub}</p>
            )}
        </article>
    );
}
