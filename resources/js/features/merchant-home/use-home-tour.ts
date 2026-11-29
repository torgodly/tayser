import { useState } from 'react';

const SEEN_KEY = 'tayser.merchant.home-tour';

function seen(): boolean {
    try {
        return (
            typeof window === 'undefined' ||
            window.localStorage.getItem(SEEN_KEY) !== null
        );
    } catch {
        return true;
    }
}

function remember(): void {
    try {
        window.localStorage.setItem(SEEN_KEY, 'done');
    } catch {
        // Storage blocked (private window): the tour shows again next time, which is harmless.
    }
}

/**
 * The home tour's step: shown once per browser on an active store's home (not on the first day, which has its own
 * window), remembered in local storage; «أعد عرض الجولة» starts it again.
 */
export function useHomeTour(eligible: boolean) {
    const [step, setStep] = useState<number | null>(() =>
        eligible && !seen() ? 0 : null,
    );

    return {
        step,
        go: (next: number) => setStep(next),
        finish: () => {
            remember();
            setStep(null);
        },
    };
}
