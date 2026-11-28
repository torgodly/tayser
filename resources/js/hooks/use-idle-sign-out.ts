import { router } from '@inertiajs/react';
import { useEffect } from 'react';

const ACTIVITY_EVENTS = ['pointerdown', 'keydown', 'scroll', 'touchstart'];

/** Grace period so the server's idle clock has run out when the page reloads. */
const GRACE_MILLISECONDS = 5_000;

/**
 * Mirrors the server's per-portal idle timeout: after `minutes` without activity the page
 * reloads, the server ends the session and sends the user to sign in, then back here.
 */
export function useIdleSignOut(minutes: number | null): void {
    useEffect(() => {
        if (minutes === null) {
            return;
        }

        let timer = 0;
        const restart = () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(
                () => router.reload(),
                minutes * 60_000 + GRACE_MILLISECONDS,
            );
        };

        restart();
        ACTIVITY_EVENTS.forEach((event) =>
            window.addEventListener(event, restart, { passive: true }),
        );

        return () => {
            window.clearTimeout(timer);
            ACTIVITY_EVENTS.forEach((event) =>
                window.removeEventListener(event, restart),
            );
        };
    }, [minutes]);
}
