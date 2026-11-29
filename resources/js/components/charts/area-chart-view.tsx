import { useId } from 'react';
import {
    Area,
    AreaChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

import {
    axisTick,
    chartTones,
    gridProps,
    type ChartDatum,
    type ChartTone,
} from './chart-theme';
import { ChartTooltipBox } from './chart-tooltip';

export type AreaChartViewProps = {
    data: ChartDatum[];
    tone?: ChartTone;
    format: (value: number) => string;
    rtl: boolean;
    height?: number;
    /** Line only, no area fill. */
    line?: boolean;
};

/**
 * Line Chart (557:63704): a 2 px tone line over a …-Area → …-Fade gradient, dashed Chart/Grid lines, a vertical guide
 * and a Marker (10 px ring) with the Chart Tooltip on hover. In RTL time runs right to left.
 */
export function AreaChartView({
    data,
    tone = 'brand',
    format,
    rtl,
    height = 200,
    line = false,
}: AreaChartViewProps) {
    const colors = chartTones[tone];
    const gradientId = useId();

    return (
        <ResponsiveContainer width="100%" height={height}>
            <AreaChart
                data={data}
                margin={{ top: 8, right: 4, bottom: 0, left: 4 }}
            >
                <defs>
                    <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor={colors.area} />
                        <stop offset="100%" stopColor={colors.fade} />
                    </linearGradient>
                </defs>
                <CartesianGrid {...gridProps} />
                <XAxis
                    dataKey="label"
                    reversed={rtl}
                    tick={axisTick}
                    tickLine={false}
                    axisLine={false}
                    interval={0}
                    padding={{ left: 12, right: 12 }}
                />
                <YAxis hide />
                <Tooltip
                    cursor={{
                        stroke: 'var(--border-strong)',
                        strokeDasharray: '3 3',
                    }}
                    content={<ChartTooltipBox format={format} />}
                />
                <Area
                    type="monotone"
                    dataKey="value"
                    stroke={colors.solid}
                    strokeWidth={2}
                    fill={line ? 'transparent' : `url(#${gradientId})`}
                    activeDot={{
                        r: 5,
                        fill: 'var(--surface)',
                        stroke: colors.solid,
                        strokeWidth: 2,
                    }}
                    isAnimationActive={false}
                />
            </AreaChart>
        </ResponsiveContainer>
    );
}
