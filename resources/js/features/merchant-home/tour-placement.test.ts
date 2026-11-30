// @vitest-environment jsdom
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { tourPlacement } from './tour-placement';

function viewport(width: number, height: number) {
    vi.stubGlobal('innerWidth', width);
    vi.stubGlobal('innerHeight', height);
}

describe('tourPlacement', () => {
    afterEach(() => vi.unstubAllGlobals());

    it('puts the card under a wide target when there is room', () => {
        viewport(1440, 900);

        expect(
            tourPlacement({ top: 100, left: 400, width: 360, height: 300 }),
        ).toMatchObject({ top: 420 });
    });

    it('keeps a tall target heading visible at 768: the card goes to the bottom, below the heading', () => {
        viewport(768, 1024);
        const placement = tourPlacement({
            top: 16,
            left: 16,
            width: 736,
            height: 900,
        });

        expect(placement?.top).toBe(1024 - 232 - 16);
        expect(Number(placement?.top)).toBeGreaterThan(16 + 72);
    });

    it('puts the card above a tall target that starts low on the screen', () => {
        viewport(768, 700);

        expect(
            tourPlacement({ top: 600, left: 16, width: 736, height: 900 })?.top,
        ).toBe(600 - 20 - 232);
    });
});
