import type { CSSProperties } from 'react';

import type { TourRect } from './use-tour-target';

const CARD_WIDTH = 316;
const GAP = 20;
const EDGE = 16;
/** A narrow target (a rail button) gets the card beside it; a card gets it below (or above when there is no room). */
const NARROW = 96;
const CARD_HEIGHT = 200;

/**
 * Where the tour card sits next to its target, in viewport pixels: beside a narrow target, aligned to its bottom;
 * under a wide one, or above it near the bottom of the screen; always inside the viewport. Centred (no style) when
 * the target is not on the page.
 */
export function tourPlacement(
    rect: TourRect | null,
): CSSProperties | undefined {
    if (rect === null || typeof window === 'undefined') {
        return undefined;
    }

    const clampLeft = (left: number) =>
        Math.min(Math.max(EDGE, left), window.innerWidth - CARD_WIDTH - EDGE);
    const clampTop = (top: number) =>
        Math.min(Math.max(EDGE, top), window.innerHeight - CARD_HEIGHT - EDGE);

    if (rect.width < NARROW) {
        const roomLeft = rect.left - GAP - CARD_WIDTH >= EDGE;

        return {
            left: clampLeft(
                roomLeft
                    ? rect.left - GAP - CARD_WIDTH
                    : rect.left + rect.width + GAP,
            ),
            top: clampTop(rect.top + rect.height - CARD_HEIGHT),
        };
    }

    const below = rect.top + rect.height + GAP;

    return {
        left: clampLeft(rect.left + (rect.width - CARD_WIDTH) / 2),
        top:
            below + CARD_HEIGHT <= window.innerHeight
                ? below
                : clampTop(rect.top - GAP - CARD_HEIGHT),
    };
}
