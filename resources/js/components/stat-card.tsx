import { cva, type VariantProps } from 'class-variance-authority';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

const deltaVariants = cva('font-bold', {
    variants: {
        tone: {
            brand: 'text-success-subtle-foreground',
            warning: 'text-warning-subtle-foreground',
            info: 'text-info-subtle-foreground',
            danger: 'text-destructive-subtle-foreground',
        },
    },
    defaultVariants: { tone: 'brand' },
});

type StatCardProps = VariantProps<typeof deltaVariants> & {
    label: ReactNode;
    sub?: ReactNode;
    value: string;
    decimals?: string;
    delta?: string;
    tail?: ReactNode;
    chart?: ReactNode;
    className?: string;
};

/**
 * The Figma KPI Card · Shell: label, sub, a Number/LG value with muted decimals, a tone delta row and an optional sparkline
 * at the bottom inline end. It is at least 152 px tall and grows with long text; the label clamps to two lines and the
 * value and delta rows keep clear of the sparkline.
 */
export function StatCard({
    label,
    sub,
    value,
    decimals,
    delta,
    tail,
    tone,
    chart,
    className,
}: StatCardProps) {
    return (
        <article
            data-slot="stat-card"
            className={cn(
                'relative flex min-h-38 flex-col gap-1.5 overflow-hidden rounded-xl border border-shell-card-border bg-shell-card p-4.5',
                className,
            )}
        >
            <h3 className="line-clamp-2 text-base font-bold text-foreground">
                {label}
            </h3>
            {sub !== undefined && (
                <p className="text-xs text-muted-foreground">{sub}</p>
            )}
            <p
                className={cn(
                    'flex items-end pt-1.5 text-2xl font-bold break-all text-foreground tabular-nums',
                    chart !== undefined && 'pe-21',
                )}
            >
                <bdi>
                    {value}
                    {decimals !== undefined && (
                        <span className="text-muted-foreground">
                            {decimals}
                        </span>
                    )}
                </bdi>
            </p>
            {(delta !== undefined || tail !== undefined) && (
                <p
                    className={cn(
                        'flex flex-wrap items-center gap-x-1.5 text-xs text-muted-foreground',
                        chart !== undefined && 'pe-21',
                    )}
                >
                    {delta !== undefined && (
                        <bdi className={deltaVariants({ tone })}>{delta}</bdi>
                    )}
                    {tail}
                </p>
            )}
            {chart !== undefined && (
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute end-0 bottom-0 h-13 w-21"
                >
                    {chart}
                </div>
            )}
        </article>
    );
}
