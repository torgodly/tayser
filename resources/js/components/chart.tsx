import { lazy, Suspense } from 'react';
import { useTranslation } from 'react-i18next';

import type { AreaChartViewProps } from '@/components/charts/area-chart-view';
import type { BarChartViewProps } from '@/components/charts/bar-chart-view';
import type { DonutChartViewProps } from '@/components/charts/donut-chart-view';
import { useDirection } from '@/components/ui/direction';
import { Skeleton } from '@/components/ui/skeleton';
import { formatNumber } from '@/lib/format';

// recharts loads only when a chart renders (ADR 0004 §7).
const BarChartView = lazy(() =>
    import('@/components/charts/bar-chart-view').then((module) => ({
        default: module.BarChartView,
    })),
);
const AreaChartView = lazy(() =>
    import('@/components/charts/area-chart-view').then((module) => ({
        default: module.AreaChartView,
    })),
);
const DonutChartView = lazy(() =>
    import('@/components/charts/donut-chart-view').then((module) => ({
        default: module.DonutChartView,
    })),
);

type Shared = {
    label: string;
    format?: (value: number) => string;
    className?: string;
};

function ChartFrame({
    label,
    height,
    className,
    data,
    format,
    children,
}: {
    label: string;
    height: number;
    className?: string;
    /** The values as a visually hidden table, so screen readers get them (the drawing is hidden from them). */
    data?: { label: string; value: number }[];
    format?: (value: number) => string;
    children: React.ReactNode;
}) {
    const { t } = useTranslation('ui');

    return (
        <figure aria-label={label} className={className}>
            {data !== undefined && format !== undefined && (
                <table className="sr-only">
                    <caption>{label}</caption>
                    <tbody>
                        {data.map((datum) => (
                            <tr key={datum.label}>
                                <th scope="row">{datum.label}</th>
                                <td>{format(datum.value)}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
            <Suspense
                fallback={
                    <Skeleton
                        className="w-full rounded-lg"
                        style={{ height }}
                        aria-label={t('loading')}
                    />
                }
            >
                <div aria-hidden={data === undefined ? undefined : true}>
                    {children}
                </div>
            </Suspense>
        </figure>
    );
}

function useChartDefaults(format: Shared['format']) {
    const { i18n } = useTranslation();
    const rtl = useDirection() === 'rtl';

    return {
        rtl,
        format:
            format ?? ((value: number) => formatNumber(value, i18n.language)),
    };
}

/** Bar Chart (557:63896), lazy-loaded; `label` names the figure for screen readers. */
export function BarChart({
    label,
    format,
    className,
    ...props
}: Shared & Omit<BarChartViewProps, 'format' | 'rtl'>) {
    const defaults = useChartDefaults(format);

    return (
        <ChartFrame
            label={label}
            height={props.height ?? 202}
            className={className}
            data={props.data}
            format={defaults.format}
        >
            <BarChartView {...props} {...defaults} />
        </ChartFrame>
    );
}

/** Line / area chart (557:63704), lazy-loaded. */
export function AreaChart({
    label,
    format,
    className,
    ...props
}: Shared & Omit<AreaChartViewProps, 'format' | 'rtl'>) {
    const defaults = useChartDefaults(format);

    return (
        <ChartFrame
            label={label}
            height={props.height ?? 200}
            className={className}
        >
            <AreaChartView {...props} {...defaults} />
        </ChartFrame>
    );
}

/** Donut chart for parts of a whole, lazy-loaded. */
export function DonutChart({
    label,
    format,
    className,
    ...props
}: Shared & Omit<DonutChartViewProps, 'format'>) {
    const { format: fallback } = useChartDefaults(format);

    return (
        <ChartFrame
            label={label}
            height={props.height ?? 180}
            className={className}
        >
            <DonutChartView {...props} format={fallback} />
        </ChartFrame>
    );
}
