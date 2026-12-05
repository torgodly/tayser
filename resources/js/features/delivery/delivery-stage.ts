import type { Attempt, DeliveryDetails, DeliveryTab } from './types';

/** The panel draws an order by where it sits on the board; one that left the board (handed over, settled) is `done`. */
export type DeliveryStage = DeliveryTab | 'done';

export function stageOf(order: DeliveryDetails): DeliveryStage {
    return order.tab ?? 'done';
}

/** The newest attempt, the one the board shows. */
export function currentAttempt(order: DeliveryDetails): Attempt | null {
    return order.deliveries.at(-1) ?? null;
}

/** When the order's timeline last recorded `type` (accepted, ready, delivered…). */
export function eventAt(
    order: DeliveryDetails,
    ...types: string[]
): string | null {
    const events = order.timeline.filter((event) => types.includes(event.type));

    return events.at(-1)?.at ?? null;
}
