import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@/components/ui/sonner';

import type { OrderResult, OrderRow, RejectionReason } from './types';

export type FlowStep =
    | { name: 'accept' | 'reasons' | 'partial' | 'ready'; order: string }
    | { name: 'reject'; order: string; reason: RejectionReason }
    | { name: 'transfer'; row: OrderRow };

const TOASTS = ['preparing', 'ready', 'resumed'] as const;

/**
 * The decision flow over the orders page: the open window (one step at a time: confirm availability → reason →
 * confirm rejection or partial…) and the server's outcome of the last decision (`order_result`, flashed once). An
 * outcome with a window replaces the step; preparing, ready, a retry and a bulk acceptance only toast.
 */
export function useOrderFlow() {
    const { t } = useTranslation('orders');
    const page = usePage();
    const flashed = (page.flash as { order_result?: OrderResult }).order_result;
    const [step, setStep] = useState<FlowStep | null>(null);
    const [dismissed, setDismissed] = useState<OrderResult | null>(null);
    const result =
        flashed !== undefined && flashed !== dismissed ? flashed : null;
    const windowed =
        result !== null &&
        !(TOASTS as readonly string[]).includes(result.kind) &&
        result.kind !== 'bulk_accepted';

    useEffect(() => {
        if (flashed === undefined) {
            return;
        }

        if (flashed.kind === 'bulk_accepted') {
            toast.success(
                t('results.bulk_accepted', {
                    accepted: flashed.accepted,
                    held: flashed.held + flashed.refused,
                }),
            );
        } else if ((TOASTS as readonly string[]).includes(flashed.kind)) {
            toast.success(t(`results.${flashed.kind}`));
        } else {
            return;
        }

        setStep(null);
    }, [flashed, t]);

    if (windowed && step !== null) {
        setStep(null);
    }

    return {
        step,
        setStep,
        result: windowed ? result : null,
        dismissResult: () => setDismissed(result),
    };
}
