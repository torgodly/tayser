import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@/components/ui/sonner';

import { bulkResultToast } from './bulk-result';

import type { OrderResult, OrderRow, RejectionReason } from './types';

export type FlowStep =
    /** `chosen`: «لماذا ترفض الطلب؟» selects the reason picked before («تراجع» from its confirmation); else Figma's first. */
    | {
          name: 'accept' | 'reasons' | 'partial' | 'ready';
          order: string;
          chosen?: RejectionReason;
      }
    /** `fromReasons`: «تراجع» goes back to the reasons with this one selected. */
    | {
          name: 'reject';
          order: string;
          reason: RejectionReason;
          fromReasons?: boolean;
      }
    | { name: 'transfer'; row: OrderRow };

const TOASTS = ['preparing', 'ready', 'resumed'] as const;

/**
 * The decision flow over the orders page: the open window (one step at a time: confirm availability → reason →
 * confirm rejection or partial…) and the server's outcome of the last decision (`order_result`, flashed once). An
 * outcome with a window replaces the step; preparing, ready, a retry and a bulk acceptance only toast.
 */
export function useOrderFlow() {
    const { t, i18n } = useTranslation('orders');
    const page = usePage();
    const flashed = (page.flash as { order_result?: OrderResult }).order_result;
    const [step, setStep] = useState<FlowStep | null>(null);
    // The outcome is kept once flashed: the sidebar reload that follows a decision brings no flash of its own.
    const [seen, setSeen] = useState<OrderResult | undefined>(flashed);
    const [result, setResult] = useState<OrderResult | null>(flashed ?? null);

    if (flashed !== seen) {
        setSeen(flashed);

        if (flashed !== undefined) {
            setResult(flashed);
        }
    }

    const windowed =
        result !== null &&
        !(TOASTS as readonly string[]).includes(result.kind) &&
        result.kind !== 'bulk_accepted';

    useEffect(() => {
        if (flashed === undefined) {
            return;
        }

        // A decision changed what needs action: the sidebar's «الطلبات» pill catches up at once.
        router.reload({ only: ['shell_counts'], async: true });

        if (flashed.kind === 'bulk_accepted') {
            const { tone, title, description } = bulkResultToast(
                t,
                flashed,
                i18n.language,
            );
            toast[tone](title, { description });
        } else if ((TOASTS as readonly string[]).includes(flashed.kind)) {
            toast.success(t(`results.${flashed.kind}`));
        } else {
            return;
        }

        setStep(null);
    }, [flashed, t, i18n.language]);

    if (windowed && step !== null) {
        setStep(null);
    }

    return {
        step,
        setStep,
        result: windowed ? result : null,
        dismissResult: () => setResult(null),
    };
}
