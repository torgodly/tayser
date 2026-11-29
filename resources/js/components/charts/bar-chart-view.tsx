import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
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

export type BarChartViewProps = {
    data: ChartDatum[];
    tone?: ChartTone;
    /** One bar emphasised in Text/Primary (Highlight=On), e.g. the current month. */
    highlightIndex?: number;
    format: (value: number) => string;
    rtl: boolean;
    height?: number;
};

/**
 * Bar Chart (557:63896): 14 px bars, radius 7 on top and 2 at the base, the tone colour with its 6 px glow; dashed
 * Chart/Grid lines; Body/XS/Medium month labels. In RTL the first month sits at the right edge.
 */
export function BarChartView({
    data,
    tone = 'brand',
    highlightIndex,
    format,
    rtl,
    height = 202,
}: BarChartViewProps) {
    const colors = chartTones[tone];

    return (
        <ResponsiveContainer width="100%" height={height}>
            <BarChart
                data={data}
                margin={{ top: 8, right: 0, bottom: 0, left: 0 }}
                barCategoryGap="20%"
            >
                <CartesianGrid {...gridProps} />
                <XAxis
                    dataKey="label"
                    reversed={rtl}
                    tick={axisTick}
                    tickLine={false}
                    axisLine={false}
                    interval={0}
                />
                <YAxis hide />
                <Tooltip
                    cursor={false}
                    content={<ChartTooltipBox format={format} />}
                />
                <Bar
                    dataKey="value"
                    barSize={14}
                    radius={[7, 7, 2, 2]}
                    style={{ filter: `drop-shadow(0 0 6px ${colors.glow})` }}
                    isAnimationActive={false}
                >
                    {data.map((datum, index) => (
                        <Cell
                            key={datum.label}
                            fill={
                                index === highlightIndex
                                    ? 'var(--foreground)'
                                    : colors.solid
                            }
                        />
                    ))}
                </Bar>
            </BarChart>
        </ResponsiveContainer>
    );
}
