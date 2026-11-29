import { useState } from 'react';

import type { StepRefusal } from '@/features/onboarding/types';

/**
 * The refusal a step came back with, until the applicant chooses to return to the form (each new refusal shows
 * again).
 */
export function useStepRefusal(refusal: StepRefusal | null) {
    const [dismissed, setDismissed] = useState<StepRefusal | null>(null);

    return {
        refusal: refusal !== null && refusal !== dismissed ? refusal : null,
        dismiss: () => setDismissed(refusal),
    };
}
