import { useId } from 'react';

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

/** The Figma Sparkline: a tone line over a fading tone area (Chart/*-Area → *-Fade), time running left to right. */
export function Sparkline({
    values,
    tone = 'brand',
    className,
}: SparklineProps) {
    const gradientId = useId();
    const max = Math.max(...values);
    const min = Math.min(...values);
    const range = max - min || 1;
    const step = values.length > 1 ? WIDTH / (values.length - 1) : 0;
    const points = values.map(
        (value, index) =>
            `${(index * step).toFixed(1)},${(4 + (1 - (value - min) / range) * (HEIGHT - 8)).toFixed(1)}`,
    );
    const line = `M${points.join(' L')}`;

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
                vectorEffect="non-scaling-stroke"
            />
        </svg>
    );
}
