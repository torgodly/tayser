import { createPortal } from 'react-dom';

import type { TourRect } from './use-tour-target';

/**
 * The tour's spotlight (4103:43398): the target stays lit in a white frame (8 px, radius 20) while the rest of the
 * page is dimmed by Background/Overlay around it. Decorative: the tour card carries the words.
 */
export function TourSpotlight({ rect }: { rect: TourRect }) {
    return createPortal(
        <div
            aria-hidden="true"
            className="pointer-events-none fixed z-50 rounded-2xl shadow-[0_0_0_9999px_var(--overlay)] ring-8 ring-surface"
            style={{
                top: rect.top,
                left: rect.left,
                width: rect.width,
                height: rect.height,
            }}
        />,
        document.body,
    );
}
