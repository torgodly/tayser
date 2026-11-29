import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const browserOnline = () =>
    typeof navigator === 'undefined' ? true : navigator.onLine;

/**
 * Whether the app can reach the server: the browser's `navigator.onLine` with its online/offline events, and an
 * Inertia visit that failed on the network (`networkError`) until the browser reports online again or a visit
 * succeeds. `dismiss` hides the state until the next drop.
 */
export function useOnlineStatus(): { online: boolean; dismiss: () => void } {
    const [online, setOnline] = useState(browserOnline);

    useEffect(() => {
        const up = () => setOnline(true);
        const down = () => setOnline(false);
        window.addEventListener('online', up);
        window.addEventListener('offline', down);
        const stopError = router.on('networkError', down);
        const stopSuccess = router.on('success', up);

        return () => {
            window.removeEventListener('online', up);
            window.removeEventListener('offline', down);
            stopError();
            stopSuccess();
        };
    }, []);

    return { online, dismiss: () => setOnline(true) };
}
