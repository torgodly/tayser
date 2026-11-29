import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from 'recharts';

import { seriesColors, type ChartDatum } from './chart-theme';
import { ChartTooltipBox } from './chart-tooltip';

export type DonutChartViewProps = {
    data: ChartDatum[];
    format: (value: number) => string;
    height?: number;
};

/**
 * A donut for parts of a whole (Stat · Activity Card Chart=Ring / Split Bar 557:63918): slices in Chart/Highlight,
 * the intent solids and Chart/Muted, 2 px Surface gaps, starting at 12 o'clock.
 */
export function DonutChartView({
    data,
    format,
    height = 180,
}: DonutChartViewProps) {
    return (
        <ResponsiveContainer width="100%" height={height}>
            <PieChart>
                <Tooltip content={<ChartTooltipBox format={format} />} />
                <Pie
                    data={data}
                    dataKey="value"
                    nameKey="label"
                    innerRadius="68%"
                    outerRadius="100%"
                    startAngle={90}
                    endAngle={-270}
                    stroke="var(--surface)"
                    strokeWidth={2}
                    isAnimationActive={false}
                >
                    {data.map((datum, index) => (
                        <Cell
                            key={datum.label}
                            fill={seriesColors[index % seriesColors.length]}
                        />
                    ))}
                </Pie>
            </PieChart>
        </ResponsiveContainer>
    );
}
