import { usePoll } from '@inertiajs/react';

/** How often the page asks for the customer's answer while a sale waits on them. */
export const SALE_POLL_MS = 4000;

/**
 * Polls the open sale while it waits on the customer (scanning the QR, or confirming in the app), so the seller
 * sees the answer arrive (MW-1.2 «بانتظار تأكيد الزبون»). Mounted only while waiting; unmounting stops it.
 */
export function SalePoller() {
    usePoll(SALE_POLL_MS, { only: ['current', 'sessions', 'counts'] });

    return null;
}
