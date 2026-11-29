import { describe, expect, it } from 'vite-plus/test';

import { monotonePath } from './monotone-path';

describe('monotonePath', () => {
    it('draws cubic segments through every point', () => {
        const path = monotonePath([
            { x: 0, y: 10 },
            { x: 10, y: 0 },
            { x: 20, y: 5 },
        ]);

        expect(path.startsWith('M0,10')).toBe(true);
        expect(path.match(/C/g)).toHaveLength(2);
        expect(path.endsWith('20,5')).toBe(true);
    });

    it('never overshoots between two equal neighbours (flat tangent at a peak)', () => {
        const path = monotonePath([
            { x: 0, y: 5 },
            { x: 10, y: 0 },
            { x: 20, y: 5 },
        ]);
        const controls = [
            ...path.matchAll(/C([\d.]+),([\d.-]+) ([\d.]+),([\d.-]+)/g),
        ];
        const ys = controls.flatMap((match) => [
            Number(match[2]),
            Number(match[4]),
        ]);

        expect(Math.min(...ys)).toBeGreaterThanOrEqual(0);
    });

    it('falls back to straight lines for one or two points', () => {
        expect(monotonePath([])).toBe('');
        expect(
            monotonePath([
                { x: 0, y: 1 },
                { x: 5, y: 2 },
            ]),
        ).toBe('M0,1 L5,2');
    });
});
