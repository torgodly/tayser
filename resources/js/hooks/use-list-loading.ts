import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/**
 * Whether a partial reload of `prop` (a filter, search or page change) is on its way, for the list's skeleton rows.
 * Background refreshes (async visits: polling) keep the rows on screen.
 */
export function useListLoading(prop: string): boolean {
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const watches = (only: string[]) => only.includes(prop);
        const offStart = router.on('start', (event) => {
            if (watches(event.detail.visit.only) && !event.detail.visit.async) {
                setLoading(true);
            }
        });
        const offFinish = router.on('finish', (event) => {
            if (watches(event.detail.visit.only)) {
                setLoading(false);
            }
        });

        return () => {
            offStart();
            offFinish();
        };
    }, [prop]);

    return loading;
}
