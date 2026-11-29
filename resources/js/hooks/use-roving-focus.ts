import {
    useEffect,
    type FocusEvent,
    type KeyboardEvent,
    type RefObject,
} from 'react';

/** Marks an element as one stop of a roving group; `data-roving-active` marks the one that holds the Tab stop. */
export const ROVING_ITEM = 'data-roving-item';

type RovingOptions = {
    /** The arrow towards the inline end (← in RTL, → in LTR), e.g. from the rail into the tree. */
    onInlineEnd?: () => void;
    /** The arrow towards the inline start (→ in RTL, ← in LTR), e.g. from the tree back to the rail. */
    onInlineStart?: () => void;
};

function itemsOf(container: HTMLElement): HTMLElement[] {
    return Array.from(
        container.querySelectorAll<HTMLElement>(`[${ROVING_ITEM}]`),
    ).filter((item) => !item.hasAttribute('disabled'));
}

function holdStop(items: HTMLElement[], stop: HTMLElement | undefined): void {
    items.forEach((item) => {
        item.tabIndex = item === stop ? 0 : -1;
    });
}

/** The element in the group that holds the Tab stop (to focus it from elsewhere). */
export function rovingStop(container: HTMLElement | null): HTMLElement | null {
    return (
        container?.querySelector<HTMLElement>(
            `[${ROVING_ITEM}][tabindex="0"]`,
        ) ?? null
    );
}

/**
 * A roving tabindex for a vertical group (APG toolbar / tree): one Tab stop, ↑/↓ move through the items (wrapping),
 * Home/End jump to the ends, Space opens a link like Enter, and the horizontal arrows (direction-aware) call
 * `onInlineEnd` / `onInlineStart`. Items carry `data-roving-item`; the current one `data-roving-active`.
 */
export function useRovingFocus(
    ref: RefObject<HTMLElement | null>,
    { onInlineEnd, onInlineStart }: RovingOptions = {},
) {
    // After each render, give the Tab stop to the active item unless focus is already inside the group.
    useEffect(() => {
        const container = ref.current;

        if (container === null || container.contains(document.activeElement)) {
            return;
        }

        const items = itemsOf(container);
        holdStop(
            items,
            items.find((item) => item.hasAttribute('data-roving-active')) ??
                items[0],
        );
    });

    const onKeyDown = (event: KeyboardEvent<HTMLElement>) => {
        const container = ref.current;
        const target = event.target;

        if (
            container === null ||
            !(target instanceof HTMLElement) ||
            !target.hasAttribute(ROVING_ITEM)
        ) {
            return;
        }

        const items = itemsOf(container);
        const index = items.indexOf(target);
        const rtl = getComputedStyle(container).direction === 'rtl';
        const toEnd = rtl ? 'ArrowLeft' : 'ArrowRight';
        const toStart = rtl ? 'ArrowRight' : 'ArrowLeft';
        const moves: Record<string, number | undefined> = {
            ArrowDown: (index + 1) % items.length,
            ArrowUp: (index - 1 + items.length) % items.length,
            Home: 0,
            End: items.length - 1,
        };
        const next = moves[event.key];

        if (next !== undefined) {
            event.preventDefault();
            holdStop(items, items[next]);
            items[next]?.focus();
        } else if (event.key === toEnd && onInlineEnd !== undefined) {
            event.preventDefault();
            onInlineEnd();
        } else if (event.key === toStart && onInlineStart !== undefined) {
            event.preventDefault();
            onInlineStart();
        } else if (event.key === ' ' && target instanceof HTMLAnchorElement) {
            event.preventDefault();
            target.click();
        }
    };

    const onFocus = (event: FocusEvent<HTMLElement>) => {
        const container = ref.current;

        if (container !== null && event.target.hasAttribute(ROVING_ITEM)) {
            holdStop(itemsOf(container), event.target);
        }
    };

    return { onKeyDown, onFocus };
}
