import { router } from '@inertiajs/react';

export type UrlQuery = Record<string, string | undefined>;

type UrlQueryOptions = {
    /** The list's URL (Wayfinder `.url()`), without the query string. */
    url: string;
    /** The query the server answered with (page props), the single source of truth. */
    query: UrlQuery;
    /** Props to reload (partial reload), e.g. ['orders']. */
    only?: string[];
};

/**
 * Filters, search, sort and page live in the URL: `apply()` merges changes into the current query, drops empty
 * values, resets the page unless it is the change, and reloads only the list props without a history entry.
 */
export function useUrlQuery({ url, query, only }: UrlQueryOptions) {
    return (changes: Record<string, string | null>) => {
        const next: Record<string, string> = {};
        const merged = {
            ...query,
            ...('page' in changes ? {} : { page: null }),
            ...changes,
        };

        for (const [key, value] of Object.entries(merged)) {
            if (value !== null && value !== undefined && value !== '') {
                next[key] = value;
            }
        }

        router.get(url, next, {
            only,
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };
}
