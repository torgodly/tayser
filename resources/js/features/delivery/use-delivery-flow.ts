import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@/components/ui/sonner';

import type { DeliveryResult } from './types';

export type FlowStep =
    | { name: 'assign' | 'code' | 'failure' | 'cash' | 'return'; order: string }
    | {
          name: 'reschedule';
          order: string;
          delivery: string;
          reason: string | null;
      };

const TOASTS = ['dispatched', 'returned'] as const;

/**
 * The steps over the delivery board: the open window (one at a time: assign, the code from the driver, the reason for
 * a failure then the second attempt, the cash) and the server's outcome of the last step (`delivery_result`, flashed
 * once). A failure opens «موعد المحاولة الثانية»; sending out and a return to the branch only toast; any other outcome
 * gets its result window. «يختار الزبون من تطبيقه» needs no request, so its window is local.
 */
export function useDeliveryFlow() {
    const { t } = useTranslation('delivery');
    const flashed = (usePage().flash as { delivery_result?: DeliveryResult })
        .delivery_result;
    const [step, setStep] = useState<FlowStep | null>(null);
    const [dismissed, setDismissed] = useState<DeliveryResult | null>(null);
    const [local, setLocal] = useState<DeliveryResult | null>(null);
    const fresh =
        flashed !== undefined && flashed !== dismissed ? flashed : null;
    const windowed =
        fresh !== null &&
        fresh.kind !== 'failed' &&
        !(TOASTS as readonly string[]).includes(fresh.kind);

    useEffect(() => {
        if (flashed === undefined) {
            return;
        }

        if ((TOASTS as readonly string[]).includes(flashed.kind)) {
            toast.success(
                t(`results.${flashed.kind}`, {
                    reference: flashed.order?.reference ?? '',
                }),
            );
            setStep(null);
        } else if (
            flashed.kind === 'failed' &&
            flashed.order !== undefined &&
            flashed.delivery !== undefined
        ) {
            setStep({
                name: 'reschedule',
                order: flashed.order.public_id,
                delivery: flashed.delivery,
                reason: flashed.reason ?? null,
            });
        }
    }, [flashed, t]);

    if (windowed && step !== null) {
        setStep(null);
    }

    return {
        step,
        setStep,
        result: local ?? (windowed ? fresh : null),
        /** «يختار الزبون من تطبيقه»: the customer's 24 hours run; the window says so. */
        showLocal: (result: DeliveryResult) => {
            setStep(null);
            setLocal(result);
        },
        dismissResult: () => {
            setLocal(null);
            setDismissed(fresh);
        },
    };
}
