import { AssignDialog } from './assign-dialog';
import { CashDialog } from './cash-dialog';
import { CodeDialog } from './code-dialog';
import { DeliveryResultDialog } from './delivery-result-dialog';
import { currentAttempt } from './delivery-stage';
import { FailureDialog } from './failure-dialog';
import { RescheduleDialog } from './reschedule-dialog';
import { ReturnDialog } from './return-dialog';
import type { DeliveryPageProps } from './types';
import type { useDeliveryFlow } from './use-delivery-flow';

/**
 * The window over the board: the outcome of the last step (MW-4.1 – 4.3 results) or the open step on the open order
 * (assign, the code from the driver, the failure's reason then the second attempt, the cash, a return to the branch).
 */
export function DeliveryDialogs({
    page,
    flow,
    codeLength,
    onDone,
}: {
    page: DeliveryPageProps;
    flow: ReturnType<typeof useDeliveryFlow>;
    codeLength: number;
    /** Back to the list; focus returns to this order's row. */
    onDone: (publicId: string | null) => void;
}) {
    const order = page.delivery;
    const step = flow.step;

    if (flow.result !== null) {
        return (
            <DeliveryResultDialog
                result={flow.result}
                onCash={() => {
                    flow.dismissResult();

                    if (
                        order !== null &&
                        flow.result?.order?.public_id === order.public_id
                    ) {
                        flow.setStep({ name: 'cash', order: order.public_id });
                    }
                }}
                onClose={() => {
                    const publicId = flow.result?.order?.public_id ?? null;
                    flow.dismissResult();
                    onDone(publicId);
                }}
            />
        );
    }

    if (step === null || order === null || step.order !== order.public_id) {
        return null;
    }

    const close = () => flow.setStep(null);
    const attempt = currentAttempt(order);

    switch (step.name) {
        case 'assign':
            return (
                <AssignDialog
                    order={order}
                    canAddDriver={page.can.drivers}
                    onClose={close}
                />
            );
        case 'code':
            return (
                <CodeDialog order={order} length={codeLength} onClose={close} />
            );
        case 'failure':
            return attempt === null ? null : (
                <FailureDialog delivery={attempt.public_id} onClose={close} />
            );
        case 'reschedule':
            return (
                <RescheduleDialog
                    delivery={step.delivery}
                    onClose={close}
                    onCustomer={() =>
                        flow.showLocal({
                            kind: 'rescheduled',
                            order: {
                                public_id: order.public_id,
                                reference: order.reference,
                            },
                            attempt_no: (attempt?.attempt_no ?? 1) + 1,
                            reason: step.reason ?? undefined,
                            scheduled_for: null,
                        })
                    }
                />
            );
        case 'cash':
            return order.cash === null ? null : (
                <CashDialog
                    cash={order.cash}
                    reference={order.reference}
                    onClose={close}
                />
            );
        default:
            return <ReturnDialog order={order} onClose={close} />;
    }
}
