import { secondsBetween, useNow } from '@/hooks/use-now';

import { awaitsReply } from './order-deadline';
import type { OrderDetails } from './types';

/** Whether the order's response window is over (a new order or one held from new, deadline not paused). */
export function useDeadlinePassed(order: OrderDetails): boolean {
    const now = useNow();

    return (
        awaitsReply(order) &&
        !order.deadline_paused &&
        secondsBetween(now, order.respond_by) === 0
    );
}
