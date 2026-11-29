import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    LabelList,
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
    /** The highlighted bar's value in a static tooltip pill above it (MW-1.0: the current month). */
    labelHighlight?: boolean;
    /** Grid lines: dashed (the DS default) or solid (MW-1.0 4103:40219). */
    grid?: 'dashed' | 'solid';
};

/** MW-1.0's three solid lines, as shares of the plot height from the top. */
const SOLID_LINES = [0.22, 0.45, 0.67];

type PillProps = {
    x?: unknown;
    y?: unknown;
    width?: unknown;
    value?: unknown;
    index?: unknown;
};

/**
 * Bar Chart (557:63896): 14 px bars, radius 7 on top and 2 at the base, the tone colour; dashed Chart/Grid lines
 * (solid on request); Body/XS/Medium month labels. With a highlighted bar (Text/Primary) only that bar glows (6 px)
 * and it can carry its value in a static Chart Tooltip pill. In RTL the first month sits at the right edge.
 */
export function BarChartView({
    data,
    tone = 'brand',
    highlightIndex,
    format,
    rtl,
    height = 202,
    labelHighlight = false,
    grid = 'dashed',
}: BarChartViewProps) {
    const colors = chartTones[tone];
    const glow = `drop-shadow(0 0 6px ${colors.glow})`;
    const pill = ({ x, y, width, value, index }: PillProps) =>
        index !== highlightIndex ||
        typeof x !== 'number' ||
        typeof y !== 'number' ||
        typeof width !== 'number' ||
        typeof value !== 'number' ? null : (
            <foreignObject
                x={x + width / 2 - 40}
                y={y - 30}
                width={80}
                height={24}
            >
                <div className="flex justify-center">
                    <ChartTooltipBox
                        active
                        payload={[{ value }]}
                        format={format}
                    />
                </div>
            </foreignObject>
        );

    return (
        <ResponsiveContainer width="100%" height={height}>
            <BarChart
                data={data}
                margin={{
                    top: labelHighlight ? 32 : 8,
                    right: 0,
                    bottom: 0,
                    left: 0,
                }}
                barCategoryGap="20%"
            >
                <CartesianGrid
                    {...gridProps}
                    strokeDasharray={
                        grid === 'solid' ? undefined : gridProps.strokeDasharray
                    }
                    horizontalCoordinatesGenerator={
                        grid === 'solid'
                            ? ({ offset }) =>
                                  SOLID_LINES.map(
                                      (share) =>
                                          (offset.top ?? 0) +
                                          (offset.height ?? 0) * share,
                                  )
                            : undefined
                    }
                />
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
                    style={
                        highlightIndex === undefined
                            ? { filter: glow }
                            : undefined
                    }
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
                            style={
                                index === highlightIndex
                                    ? { filter: glow }
                                    : undefined
                            }
                        />
                    ))}
                    {labelHighlight && (
                        <LabelList dataKey="value" content={pill} />
                    )}
                </Bar>
            </BarChart>
        </ResponsiveContainer>
    );
}
