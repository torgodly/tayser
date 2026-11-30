import { AcceptDialog } from './accept-dialog';
import { PartialDialog } from './partial-dialog';
import { ReadyDialog } from './ready-dialog';
import { ReasonsDialog } from './reasons-dialog';
import { RejectDialog } from './reject-dialog';
import type { OrderDetails } from './types';
import type { FlowStep } from './use-order-flow';

type OrderStep = Exclude<FlowStep, { name: 'transfer' }>;

/**
 * The step of a decision on the open order, while the order is still where the step applies: accepting and partly
 * rejecting a new order, readiness in preparation, the reasons and the rejection of a new order or one on hold. A step
 * the order has moved past (an acceptance that put it on hold) gives way to the order's own window.
 */
export function activeStep(
    step: FlowStep | null,
    order: OrderDetails,
): OrderStep | null {
    if (
        step === null ||
        step.name === 'transfer' ||
        step.order !== order.public_id
    ) {
        return null;
    }

    const statuses =
        step.name === 'ready'
            ? ['accepted', 'preparing']
            : step.name === 'accept' || step.name === 'partial'
              ? ['new']
              : ['new', 'on_hold'];

    return statuses.includes(order.status) ? step : null;
}

/** One decision window (MW-3.2 – MW-3.3) for the open order. */
export function OrderStepDialog({
    order,
    step: active,
    onStep,
    onClose,
}: {
    order: OrderDetails;
    step: OrderStep;
    onStep: (step: FlowStep) => void;
    onClose: () => void;
}) {
    switch (active?.name) {
        case 'accept':
            return <AcceptDialog order={order} onClose={onClose} />;
        case 'ready':
            return <ReadyDialog order={order} onClose={onClose} />;
        case 'partial':
            return <PartialDialog order={order} onClose={onClose} />;
        case 'reject':
            return (
                <RejectDialog
                    order={order}
                    reason={active.reason}
                    onClose={
                        active.fromReasons === true
                            ? () =>
                                  onStep({
                                      name: 'reasons',
                                      order: order.public_id,
                                      chosen: active.reason,
                                  })
                            : onClose
                    }
                />
            );
        case 'reasons':
            return (
                <ReasonsDialog
                    partial={order.status === 'new' && order.items.length > 1}
                    chosen={active.chosen ?? 'out_of_stock'}
                    onPick={(choice) =>
                        onStep(
                            choice === 'partial'
                                ? { name: 'partial', order: order.public_id }
                                : {
                                      name: 'reject',
                                      order: order.public_id,
                                      reason: choice,
                                      fromReasons: true,
                                  },
                        )
                    }
                    onClose={onClose}
                />
            );
        default:
            return null;
    }
}
