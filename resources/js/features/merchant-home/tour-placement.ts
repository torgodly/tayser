import type { CSSProperties } from 'react';

import type { TourRect } from './use-tour-target';

const CARD_WIDTH = 316;
const GAP = 20;
const EDGE = 16;
/** A narrow target (a rail button) gets the card beside it; a card gets it below (or above when there is no room). */
const NARROW = 96;
const CARD_HEIGHT = 232;
/** The target card's header (title and subtitle), which the tour card must leave visible. */
const HEADING = 72;

/**
 * Where the tour card sits next to its target, in viewport pixels: beside a narrow target, aligned to its bottom;
 * under a wide one, or above it near the bottom of the screen, or at the bottom of the screen below the target's
 * heading when neither fits. Centred (no style) when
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
    const above = rect.top - GAP - CARD_HEIGHT;
    // A target taller than the room around it (the tasks card at 768): the card sits at the bottom of the screen,
    // never over the target's heading, and the page scrolls under it.
    const bottom = Math.max(
        window.innerHeight - CARD_HEIGHT - EDGE,
        rect.top + HEADING + GAP,
    );

    return {
        left: clampLeft(rect.left + (rect.width - CARD_WIDTH) / 2),
        top:
            below + CARD_HEIGHT <= window.innerHeight
                ? below
                : above >= EDGE
                  ? above
                  : bottom,
    };
}
