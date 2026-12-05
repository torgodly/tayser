import { useNow } from '@/hooks/use-now';

import { deadlinePassed } from './order-deadline';
import type { OrderDetails } from './types';

/** Whether the order's response window is over (a new order or one held from new, deadline not paused), live. */
export function useDeadlinePassed(order: OrderDetails): boolean {
    const now = useNow();

    return deadlinePassed(order, now);
}
