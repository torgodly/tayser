import { useEffect, useState } from 'react';

const secondsUntil = (iso: string | null): number =>
    iso === null
        ? 0
        : Math.max(0, Math.round((Date.parse(iso) - Date.now()) / 1000));

/** Seconds left until an ISO deadline (0 when null or past), ticking once a second; follows a new deadline. */
export function useSecondsUntil(deadline: string | null): number {
    const [seconds, setSeconds] = useState(() => secondsUntil(deadline));
    const [trackedDeadline, setTrackedDeadline] = useState(deadline);

    if (trackedDeadline !== deadline) {
        setTrackedDeadline(deadline);
        setSeconds(secondsUntil(deadline));
    }

    useEffect(() => {
        if (deadline === null) {
            return;
        }

        const timer = window.setInterval(
            () => setSeconds(secondsUntil(deadline)),
            1000,
        );

        return () => window.clearInterval(timer);
    }, [deadline]);

    return seconds;
}
