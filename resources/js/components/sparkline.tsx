import { useId } from 'react';

import { monotonePath } from '@/lib/monotone-path';
import { cn } from '@/lib/utils';

const toneStyles = {
    brand: 'text-primary [--spark-area:var(--chart-brand-area)] [--spark-fade:var(--chart-brand-fade)]',
    warning:
        'text-warning [--spark-area:var(--chart-warning-area)] [--spark-fade:var(--chart-warning-fade)]',
    info: 'text-info [--spark-area:var(--chart-info-area)] [--spark-fade:var(--chart-info-fade)]',
    danger: 'text-destructive [--spark-area:var(--chart-danger-area)] [--spark-fade:var(--chart-danger-fade)]',
} as const;

type SparklineProps = {
    values: number[];
    tone?: keyof typeof toneStyles;
    className?: string;
};

const WIDTH = 84;
const HEIGHT = 52;
/** Room above the highest point and below the lowest, so the stroke never clips and a flat series sits low. */
const TOP = 6;
const BOTTOM = 10;

/**
 * The Figma Sparkline (KPI Card · Shell): a smooth (monotone cubic) tone line over a fading tone area
 * (Chart/*-Area → *-Fade), time running left to right. A flat series draws a low flat line.
 */
export function Sparkline({
    values,
    tone = 'brand',
    className,
}: SparklineProps) {
    const gradientId = useId();
    const max = Math.max(...values);
    const min = Math.min(...values);
    const range = max - min;
    const step = values.length > 1 ? WIDTH / (values.length - 1) : 0;
    const points = values.map((value, index) => ({
        x: index * step,
        y:
            range === 0
                ? HEIGHT - BOTTOM
                : TOP + (1 - (value - min) / range) * (HEIGHT - TOP - BOTTOM),
    }));
    const line = monotonePath(points);

    return (
        <svg
            viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
            preserveAspectRatio="none"
            aria-hidden="true"
            className={cn('size-full', toneStyles[tone], className)}
        >
            <defs>
                <linearGradient id={gradientId} x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0" stopColor="var(--spark-area)" />
                    <stop offset="1" stopColor="var(--spark-fade)" />
                </linearGradient>
            </defs>
            <path
                d={`${line} L${WIDTH},${HEIGHT} L0,${HEIGHT} Z`}
                fill={`url(#${gradientId})`}
            />
            <path
                d={line}
                fill="none"
                stroke="currentColor"
                strokeWidth="1.5"
                strokeLinejoin="round"
                strokeLinecap="round"
                vectorEffect="non-scaling-stroke"
            />
        </svg>
    );
}
