type ChartTooltipBoxProps = {
    active?: boolean;
    payload?: readonly { value?: unknown }[];
    format: (value: number) => string;
};

/** Chart Tooltip (468:206): Surface pill, 1 px Border/Strong, radius 6, px8, py4, Body/XS/Bold Text/Primary. */
export function ChartTooltipBox({
    active,
    payload,
    format,
}: ChartTooltipBoxProps) {
    const value = payload?.[0]?.value;

    if (active !== true || typeof value !== 'number') {
        return null;
    }

    return (
        <div className="rounded-sm border border-border-strong bg-surface px-2 py-1 text-2xs font-bold text-foreground tabular-nums">
            <bdi>{format(value)}</bdi>
        </div>
    );
}
