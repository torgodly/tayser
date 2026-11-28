import { useEffect, useState } from 'react';

/** Seconds left from `initialSeconds` down to 0, ticking once a second; restarts when the start value changes. */
export function useCountdown(initialSeconds: number): number {
    const [remaining, setRemaining] = useState(initialSeconds);
    const [startedFrom, setStartedFrom] = useState(initialSeconds);

    if (startedFrom !== initialSeconds) {
        setStartedFrom(initialSeconds);
        setRemaining(initialSeconds);
    }

    useEffect(() => {
        if (remaining <= 0) {
            return;
        }

        const timer = window.setTimeout(
            () => setRemaining((seconds) => Math.max(0, seconds - 1)),
            1000,
        );

        return () => window.clearTimeout(timer);
    }, [remaining]);

    return remaining;
}
