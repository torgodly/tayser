import { useEffect, useState } from 'react';

export type TourRect = {
    top: number;
    left: number;
    width: number;
    height: number;
};

/**
 * The on-screen box of the tour's current target (`[data-tour=…]`), kept in step with scrolling and resizing; null
 * when the target is not on the page (the rail is hidden below 1024).
 */
export function useTourTarget(selector: string | null): TourRect | null {
    const [rect, setRect] = useState<TourRect | null>(null);

    useEffect(() => {
        if (selector === null) {
            return;
        }

        const measure = () => {
            const target = document.querySelector(selector);
            const box = target?.getBoundingClientRect();
            setRect(
                box === undefined || box.width === 0
                    ? null
                    : {
                          top: box.top,
                          left: box.left,
                          width: box.width,
                          height: box.height,
                      },
            );
        };
        document.querySelector(selector)?.scrollIntoView({ block: 'nearest' });
        measure();
        window.addEventListener('resize', measure);
        window.addEventListener('scroll', measure, true);

        return () => {
            window.removeEventListener('resize', measure);
            window.removeEventListener('scroll', measure, true);
        };
    }, [selector]);

    return selector === null ? null : rect;
}
