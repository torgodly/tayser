import { HoldDialog } from './hold-dialog';
import { closedKind } from './order-outcomes';
import { OrderOutcomeDialog } from './order-outcome-dialog';
import { activeStep, OrderStepDialog } from './order-step-dialog';
import { TransferDialog } from './transfer-dialog';
import { TransferredDialog } from './transferred-dialog';
import type { OrdersPageProps } from './types';
import type { FlowStep, useOrderFlow } from './use-order-flow';

/**
 * Every window of MW-3.2 – MW-3.4 over the page: the step of the decision in progress (for the open order), the outcome
 * of the last decision, or, for an order opened from the list, its hold or closed-order window.
 */
export function OrderDialogs({
    page,
    flow,
    onDone,
}: {
    page: OrdersPageProps;
    flow: ReturnType<typeof useOrderFlow>;
    onDone: (publicId?: string) => void;
}) {
    const { step, setStep, result } = flow;
    const order = page.order;
    const back = () => setStep(null);
    const hours = page.branch?.response_hours ?? 24;
    const done = () => onDone(order?.public_id);
    const finish = () => {
        flow.dismissResult();
        done();
    };

    if (result !== null) {
        if (result.kind === 'transferred') {
            return <TransferredDialog result={result} onClose={finish} />;
        }

        const kind =
            result.kind === 'partial'
                ? 'partial'
                : result.kind === 'rejected'
                  ? 'rejected'
                  : 'accepted';

        return order === null ? null : (
            <OrderOutcomeDialog
                kind={kind}
                order={order}
                hours={hours}
                canPreparePartial={page.can.prepare_partial}
                onPrepared={flow.dismissResult}
                onClose={finish}
            />
        );
    }

    if (step?.name === 'transfer') {
        return (
            <TransferDialog
                order={step.row}
                branches={page.branches}
                onClose={back}
            />
        );
    }

    if (order === null || (step !== null && step.order !== order.public_id)) {
        return null;
    }

    const go = (next: FlowStep) => setStep(next);
    const active = activeStep(step, order);

    if (active !== null) {
        return (
            <OrderStepDialog
                order={order}
                step={active}
                onStep={go}
                onClose={back}
            />
        );
    }

    if (order.status === 'on_hold') {
        return (
            <HoldDialog
                order={order}
                canRespond={page.can.respond}
                onReject={() =>
                    go(
                        order.hold?.reason === 'out_of_stock'
                            ? {
                                  name: 'reject',
                                  order: order.public_id,
                                  reason: 'out_of_stock',
                              }
                            : { name: 'reasons', order: order.public_id },
                    )
                }
                onClose={done}
            />
        );
    }

    const closed = closedKind(order);

    return closed === null ? null : (
        <OrderOutcomeDialog
            kind={closed}
            order={order}
            hours={hours}
            canPreparePartial={page.can.prepare_partial}
            onPrepared={done}
            onClose={done}
        />
    );
}
