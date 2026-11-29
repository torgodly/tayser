import { router, usePage } from '@inertiajs/react';

import merchant from '@/routes/merchant';

import type { SalesPageProps } from './types';

const ONLY = ['current', 'sessions', 'counts', 'flash'];

/**
 * Moves between the sales list and one sale's panel through the URL (`?session=`), keeping the list and scroll; the
 * owner's selling branch (`?branch=`) stays in the URL too.
 */
export function useSaleNavigation() {
    const { branches, branch } = usePage<SalesPageProps>().props;
    const branchQuery = branches.length > 0 ? { branch: branch.public_id } : {};
    const visit = (query: Record<string, string>) =>
        router.get(
            merchant.sales.new.url(),
            { ...branchQuery, ...query },
            { preserveState: true, preserveScroll: true, only: ONLY },
        );

    return {
        open: (session: string) => visit({ session }),
        close: () => visit({}),
        branchQuery,
        only: ONLY,
    };
}
