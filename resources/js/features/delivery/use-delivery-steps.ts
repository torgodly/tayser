import { router } from '@inertiajs/react';

import merchant from '@/routes/merchant';

import type { DeliveryStep } from './delivery-row-actions';
import type { DeliveryRow } from './types';
import type { useDeliveryFlow } from './use-delivery-flow';
import type { useDeliveryUrl } from './use-delivery-url';

/** The order a step is for: its id and its newest attempt. */
type StepTarget = Pick<DeliveryRow, 'public_id' | 'delivery'>;

/**
 * Runs a step from a row's ⋯ menu or the panel: sending out and resending the text post at once, the pickup at the
 * branch opens the shell's handover window, and every other step opens its window over the order's panel (opened
 * first, and loaded, when the step came from the table).
 */
export function useDeliverySteps({
    openOrder,
    flow,
    url,
    onHandover,
}: {
    openOrder: string | null;
    flow: ReturnType<typeof useDeliveryFlow>;
    url: ReturnType<typeof useDeliveryUrl>;
    onHandover: () => void;
}) {
    return (step: DeliveryStep, target: StepTarget) => {
        const attempt = target.delivery;

        if (step === 'handover') {
            onHandover();

            return;
        }

        if (step === 'dispatch' || step === 'resend') {
            const route =
                step === 'dispatch'
                    ? merchant.delivery.dispatch.store
                    : merchant.delivery.text.store;

            if (attempt !== null) {
                router.post(
                    route.url(attempt.public_id),
                    {},
                    { preserveScroll: true },
                );
            }

            return;
        }

        const show = () => {
            if (step === 'reschedule' && attempt !== null) {
                flow.setStep({
                    name: 'reschedule',
                    order: target.public_id,
                    delivery: attempt.public_id,
                    reason: attempt.failure_reason,
                });
            } else if (step !== 'open' && step !== 'reschedule') {
                flow.setStep({ name: step, order: target.public_id });
            }
        };

        // From the table, the panel opens first and the window over it once it has: each takes focus in turn, so the
        // window lands on its title and Escape gives focus back to the panel, not to the page behind both.
        if (openOrder === target.public_id) {
            show();
        } else {
            url.openOrder(target.public_id, show);
        }
    };
}
