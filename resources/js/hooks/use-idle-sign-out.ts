import { router } from '@inertiajs/react';
import { useEffect } from 'react';

const ACTIVITY_EVENTS = ['pointerdown', 'keydown', 'scroll', 'touchstart'];

/** Grace period so the server's idle clock has run out when the page reloads. */
const GRACE_MILLISECONDS = 5_000;

/** Activity is reported to the server at most this often. */
const KEEP_ALIVE_EVERY_MILLISECONDS = 60_000;

function xsrfToken(): string {
    const match = /(?:^|; )XSRF-TOKEN=([^;]*)/.exec(document.cookie);

    return match === null ? '' : decodeURIComponent(match[1] ?? '');
}

/** Tells the server the user is active (typing sends no request of its own). */
export function sendKeepAlive(url: string): void {
    void fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'X-XSRF-TOKEN': xsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
    }).catch(() => {
        // Offline: the idle timer below still signs out on time; nothing to recover here.
    });
}

/**
 * Mirrors the server's per-portal idle timeout. While the user is active, a keep-alive reaches
 * the server at most once a minute, so typing a long form never ends the session. After
 * `minutes` without activity the page reloads, the server ends the session and sends the user
 * to sign in, then back here.
 */
export function useIdleSignOut(
    minutes: number | null,
    keepAliveUrl: string,
): void {
    useEffect(() => {
        if (minutes === null) {
            return;
        }

        let timer = 0;
        let lastKeepAlive = Date.now();
        const onActivity = () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(
                () => router.reload(),
                minutes * 60_000 + GRACE_MILLISECONDS,
            );

            if (Date.now() - lastKeepAlive >= KEEP_ALIVE_EVERY_MILLISECONDS) {
                lastKeepAlive = Date.now();
                sendKeepAlive(keepAliveUrl);
            }
        };

        onActivity();
        ACTIVITY_EVENTS.forEach((event) =>
            window.addEventListener(event, onActivity, { passive: true }),
        );

        return () => {
            window.clearTimeout(timer);
            ACTIVITY_EVENTS.forEach((event) =>
                window.removeEventListener(event, onActivity),
            );
        };
    }, [minutes, keepAliveUrl]);
}
