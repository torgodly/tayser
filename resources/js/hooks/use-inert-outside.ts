import { useEffect } from 'react';

/** Layers that stay reachable above a modal: the toast region (sonner marks it as a top layer). */
const TOP_LAYERS = '[data-react-aria-top-layer]';

/**
 * Makes everything outside `element` inert (hidden from assistive tech and unfocusable) while it is mounted,
 * as a modal dialog requires. The element's own portal and the toast region stay reachable.
 */
export function useInertOutside(element: HTMLElement | null): void {
    useEffect(() => {
        if (element === null) {
            return undefined;
        }

        const topLayers = Array.from(
            document.body.querySelectorAll(TOP_LAYERS),
        );
        const madeInert: Element[] = [];

        const visit = (parent: Element): void => {
            for (const child of Array.from(parent.children)) {
                if (
                    child.contains(element) ||
                    topLayers.includes(child) ||
                    child.tagName === 'SCRIPT'
                ) {
                    continue;
                }

                if (topLayers.some((layer) => child.contains(layer))) {
                    visit(child);

                    continue;
                }

                if (!child.hasAttribute('inert')) {
                    child.setAttribute('inert', '');
                    madeInert.push(child);
                }
            }
        };

        visit(document.body);

        return () => {
            madeInert.forEach((child) => child.removeAttribute('inert'));
        };
    }, [element]);
}
