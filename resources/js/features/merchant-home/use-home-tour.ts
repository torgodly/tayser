import { router } from '@inertiajs/react';
import { useState } from 'react';

import merchant from '@/routes/merchant';

/**
 * The home tour's step: shown once per user on an active store's home (not on the first day, which has its own
 * window). Finishing or skipping it is saved on the account (DismissHomeTour), so another browser does not show it
 * again; «أعد عرض الجولة» starts it again.
 */
export function useHomeTour(eligible: boolean, seen: boolean) {
    const [step, setStep] = useState<number | null>(() =>
        eligible && !seen ? 0 : null,
    );

    return {
        step,
        go: (next: number) => setStep(next),
        finish: () => {
            setStep(null);

            if (!seen) {
                router.post(
                    merchant.homeTour.dismiss.url(),
                    {},
                    {
                        preserveScroll: true,
                        preserveState: true,
                        only: ['tour_seen'],
                    },
                );
            }
        },
    };
}
