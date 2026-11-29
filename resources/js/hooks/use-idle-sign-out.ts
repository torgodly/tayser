import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

import { postForm } from '@/lib/http';

const ACTIVITY_EVENTS = ['pointerdown', 'keydown', 'scroll', 'touchstart'];

/** Grace period so the server's idle clock has run out when the page reloads. */
const GRACE_MILLISECONDS = 5_000;

/** Activity is reported to the server at most this often. */
const KEEP_ALIVE_EVERY_MILLISECONDS = 60_000;

/** The warning opens this long before the session ends (WCAG 2.2.1 asks for at least 20 seconds). */
export const IDLE_WARNING_MILLISECONDS = 2 * 60_000;

const CHANNEL = 'tayser.session';

type SessionMessage = { touchedAt: number };

/** Tells the server the user is active (typing sends no request of its own). */
export function sendKeepAlive(url: string): void {
    postForm(url).catch(() => {
        // Offline: the idle timer still signs out on time; nothing to recover here.
    });
}

/**
 * Shares "the server saw this session at …" with the portal's other tabs: a BroadcastChannel where the browser
 * has one, else a `storage` event. Storage can be unavailable (private mode); the tab then keeps its own clock.
 */
function openSessionChannel(onMessage: (message: SessionMessage) => void) {
    const read = (data: unknown) => {
        if (
            typeof data === 'object' &&
            data !== null &&
            'touchedAt' in data &&
            typeof data.touchedAt === 'number'
        ) {
            onMessage({ touchedAt: data.touchedAt });
        }
    };

    if (typeof BroadcastChannel !== 'undefined') {
        const channel = new BroadcastChannel(CHANNEL);
        channel.onmessage = (event: MessageEvent<unknown>) => read(event.data);

        return {
            post: (message: SessionMessage) => channel.postMessage(message),
            close: () => channel.close(),
        };
    }

    const onStorage = (event: StorageEvent) => {
        if (event.key === CHANNEL && event.newValue !== null) {
            try {
                read(JSON.parse(event.newValue));
            } catch {
                // Another app wrote the key; ignore it.
            }
        }
    };
    window.addEventListener('storage', onStorage);

    return {
        post: (message: SessionMessage) => {
            try {
                window.localStorage.setItem(CHANNEL, JSON.stringify(message));
            } catch {
                // Storage is disabled: this tab keeps its own clock.
            }
        },
        close: () => window.removeEventListener('storage', onStorage),
    };
}

export type IdleSession = {
    /** When the session ends (epoch ms) while the warning is showing; null otherwise. */
    endsAt: number | null;
    /** «متابعة الجلسة»: tells the server the user is here and closes the warning in every tab. */
    stayActive: () => void;
};

/**
 * Mirrors the server's per-portal idle timeout. The clock follows the server's: it restarts on every visit and on
 * each keep-alive, which activity sends at most once a minute, so typing a long form never ends the session. Two
 * minutes before the end a warning opens (`endsAt`); «متابعة الجلسة» extends the session. The clock is shared with
 * the portal's other tabs, so work in one tab keeps them all open. At the end the page reloads: the server ends the
 * session and sends the user to sign in, then back to this page, where form drafts are restored.
 */
export function useIdleSignOut(
    minutes: number | null,
    keepAliveUrl: string,
): IdleSession {
    const [endsAt, setEndsAt] = useState<number | null>(null);
    const stayActiveRef = useRef<() => void>(() => undefined);

    useEffect(() => {
        if (minutes === null) {
            return;
        }

        const timeout = minutes * 60_000;
        let touchedAt = Date.now();
        let warning = false;
        let warnTimer = 0;
        let endTimer = 0;

        const schedule = () => {
            window.clearTimeout(warnTimer);
            window.clearTimeout(endTimer);
            const end = touchedAt + timeout;
            warnTimer = window.setTimeout(
                () => {
                    warning = true;
                    setEndsAt(end);
                },
                end - IDLE_WARNING_MILLISECONDS - Date.now(),
            );
            endTimer = window.setTimeout(
                () => router.reload(),
                end + GRACE_MILLISECONDS - Date.now(),
            );
        };

        const touched = (at: number) => {
            touchedAt = Math.max(touchedAt, at);
            warning = false;
            setEndsAt(null);
            schedule();
        };

        const channel = openSessionChannel((message) =>
            touched(message.touchedAt),
        );

        const keepAlive = () => {
            const at = Date.now();
            sendKeepAlive(keepAliveUrl);
            touched(at);
            channel.post({ touchedAt: at });
        };

        const onActivity = () => {
            // While the warning shows, only «متابعة الجلسة» (or another tab) extends the session.
            if (
                !warning &&
                Date.now() - touchedAt >= KEEP_ALIVE_EVERY_MILLISECONDS
            ) {
                keepAlive();
            }
        };

        // Every Inertia request (visits, partial reloads) also restarts the server's clock.
        const stopListening = router.on('finish', () => {
            const at = Date.now();
            touched(at);
            channel.post({ touchedAt: at });
        });

        stayActiveRef.current = keepAlive;
        schedule();
        ACTIVITY_EVENTS.forEach((event) =>
            window.addEventListener(event, onActivity, { passive: true }),
        );

        return () => {
            window.clearTimeout(warnTimer);
            window.clearTimeout(endTimer);
            channel.close();
            stopListening();
            ACTIVITY_EVENTS.forEach((event) =>
                window.removeEventListener(event, onActivity),
            );
        };
    }, [minutes, keepAliveUrl]);

    return { endsAt, stayActive: () => stayActiveRef.current() };
}
