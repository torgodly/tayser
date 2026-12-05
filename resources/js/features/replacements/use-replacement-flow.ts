import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@/components/ui/sonner';

import type { RejectionReason, ReplacementResult } from './types';

export type StepName =
    | 'method'
    | 'reasons'
    | 'reject'
    | 'warranty'
    | 'confirm'
    | 'no_replacement'
    | 'handover';

/**
 * The window open over the request: `reason` is the rejection's (and the one «تراجع» brings back to the list of
 * reasons), `branch` the stock the replacement comes from when it is another branch's (MW-5.4 «تحويل البديل»).
 */
export type ReplacementStep = {
    name: StepName;
    request: string;
    reason?: RejectionReason;
    branch?: string;
};

const TOASTS: ReplacementResult['kind'][] = ['arrived', 'evidence'];

/**
 * The decision flow over the replacements page: one window at a time, and the server's outcome of the last decision
 * (`replacement_result`, flashed once). An outcome with a window replaces the step; the product's arrival and the
 * dispute evidence only toast.
 */
export function useReplacementFlow() {
    const { t } = useTranslation('replacements');
    const flashed = (
        usePage().flash as { replacement_result?: ReplacementResult }
    ).replacement_result;
    const [step, setStep] = useState<ReplacementStep | null>(null);
    const [seen, setSeen] = useState<ReplacementResult | undefined>(flashed);
    const [result, setResult] = useState<ReplacementResult | null>(
        flashed ?? null,
    );

    if (flashed !== seen) {
        setSeen(flashed);

        if (flashed !== undefined) {
            setResult(flashed);
        }
    }

    const windowed = result !== null && !TOASTS.includes(result.kind);

    useEffect(() => {
        if (flashed === undefined) {
            return;
        }

        router.reload({ only: ['shell_counts'], async: true });

        if (TOASTS.includes(flashed.kind)) {
            toast.success(t(`results.${flashed.kind}`));
            setStep(null);
        }
    }, [flashed, t]);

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

export type ReplacementFlow = ReturnType<typeof useReplacementFlow>;
