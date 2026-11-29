/** Chart tones and their Figma tokens (Charts 557:63454): solid, area gradient start (…-Area) and end (…-Fade), glow. */
export const chartTones = {
    brand: {
        solid: 'var(--primary)',
        area: 'var(--chart-brand-area)',
        fade: 'var(--chart-brand-fade)',
        glow: 'var(--chart-brand-glow)',
    },
    info: {
        solid: 'var(--info)',
        area: 'var(--chart-info-area)',
        fade: 'var(--chart-info-fade)',
        glow: 'var(--chart-info-glow)',
    },
    warning: {
        solid: 'var(--warning)',
        area: 'var(--chart-warning-area)',
        fade: 'var(--chart-warning-fade)',
        glow: 'var(--chart-warning-glow)',
    },
    danger: {
        solid: 'var(--destructive)',
        area: 'var(--chart-danger-area)',
        fade: 'var(--chart-danger-fade)',
        glow: 'var(--chart-danger-glow)',
    },
} as const;

export type ChartTone = keyof typeof chartTones;

export type ChartDatum = { label: string; value: number };

/** Axis labels: Body/XS/Medium 11/16, Text/Tertiary. */
export const axisTick = {
    fill: 'var(--muted-foreground)',
    fontSize: 11,
    fontWeight: 500,
} as const;

/** Horizontal grid: Component/Chart/Grid, dashed as drawn. */
export const gridProps = {
    stroke: 'var(--chart-grid)',
    strokeDasharray: '3 3',
    vertical: false,
} as const;

/** Series colours for parts-of-a-whole: Chart/Highlight, then the intent solids, then Chart/Muted (gap DS-G4). */
export const seriesColors = [
    'var(--chart-1)',
    'var(--info)',
    'var(--warning)',
    'var(--destructive)',
    'var(--chart-2)',
] as const;
