import { usePoll } from '@inertiajs/react';
import { useEffect } from 'react';

import { LIST_PROPS } from './use-orders-url';

/** How often the list, its counts and the sidebar's pill refresh while the page is in view. */
export const ORDERS_POLL_MS = 45_000;

/**
 * Keeps «الطلبات» live: new orders, the KPI counts and the shell's counts come back every 45 s as a background partial
 * reload (the rows stay on screen), paused while the tab is hidden and while a decision window is open.
 */
export function useOrdersPolling(paused: boolean): void {
    const { start, stop } = usePoll(
        ORDERS_POLL_MS,
        { only: LIST_PROPS, async: true },
        { autoStart: false },
    );

    useEffect(() => {
        const sync = () =>
            document.visibilityState === 'visible' && !paused
                ? start()
                : stop();

        sync();
        document.addEventListener('visibilitychange', sync);

        return () => {
            document.removeEventListener('visibilitychange', sync);
            stop();
        };
    }, [paused, start, stop]);
}
