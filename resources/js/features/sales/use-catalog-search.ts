import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const SEARCH_DELAY_MS = 300;

/**
 * Reloads the page's `catalog` prop 300 ms after the cart search changes (MW-1.2), with its loading and failed
 * states; an empty term loads nothing.
 */
export function useCatalogSearch(term: string): {
    searching: boolean;
    failed: boolean;
} {
    const [searching, setSearching] = useState(false);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        if (term.trim() === '') {
            return;
        }

        const timer = window.setTimeout(() => {
            router.reload({
                only: ['catalog'],
                data: { q: term.trim() },
                onStart: () => setSearching(true),
                onFinish: () => setSearching(false),
                onSuccess: () => setFailed(false),
                onHttpException: () => {
                    setFailed(true);

                    return false;
                },
            });
        }, SEARCH_DELAY_MS);

        return () => window.clearTimeout(timer);
    }, [term]);

    return { searching, failed };
}
