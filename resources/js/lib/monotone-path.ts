type Point = { x: number; y: number };

const round = (value: number) => Number(value.toFixed(2));

/**
 * An SVG path through the points as a monotone cubic curve (Fritsch–Carlson, the curve recharts and d3 call
 * "monotone"): smooth, and never overshooting between two points, so a sparkline shows no false peaks.
 */
export function monotonePath(points: Point[]): string {
    const [first] = points;

    if (first === undefined) {
        return '';
    }

    if (points.length < 3) {
        return points
            .map(
                (point, index) =>
                    `${index === 0 ? 'M' : 'L'}${round(point.x)},${round(point.y)}`,
            )
            .join(' ');
    }

    const slopes = points.slice(1).map((point, index) => {
        const previous = points[index] ?? point;
        const run = point.x - previous.x;

        return run === 0 ? 0 : (point.y - previous.y) / run;
    });
    const tangents = points.map((_, index) => {
        const before = slopes[index - 1];
        const after = slopes[index];

        if (before === undefined || after === undefined) {
            return before ?? after ?? 0;
        }

        return before * after <= 0
            ? 0
            : (2 * before * after) / (before + after);
    });

    return points.reduce((path, point, index) => {
        if (index === 0) {
            return `M${round(point.x)},${round(point.y)}`;
        }

        const previous = points[index - 1] ?? point;
        const third = (point.x - previous.x) / 3;
        const start = tangents[index - 1] ?? 0;
        const end = tangents[index] ?? 0;

        return `${path} C${round(previous.x + third)},${round(previous.y + start * third)} ${round(point.x - third)},${round(point.y - end * third)} ${round(point.x)},${round(point.y)}`;
    }, '');
}
