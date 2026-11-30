import { useSyncExternalStore } from 'react';

const MINUTE_MS = 60_000;

const listeners = new Set<() => void>();
let now = Date.now();
let timer: number | undefined;

/** Ticks on each minute boundary, so «يتبقى 40 دقيقة» turns with the clock; one timer however many readers. */
function schedule(): void {
    timer = window.setTimeout(
        () => {
            now = Date.now();
            listeners.forEach((listener) => listener());
            schedule();
        },
        MINUTE_MS - (Date.now() % MINUTE_MS) + 50,
    );
}

function subscribe(listener: () => void): () => void {
    if (listeners.size === 0) {
        now = Date.now();
        schedule();
    }

    listeners.add(listener);

    return () => {
        listeners.delete(listener);

        if (listeners.size === 0) {
            window.clearTimeout(timer);
        }
    };
}

const snapshot = () => now;

/**
 * The current time in milliseconds, shared and refreshed once a minute: enough for hours-and-minutes copy (deadlines,
 * «جاهز منذ ساعة») without re-rendering every row each second. Use `useSecondsUntil` for a seconds countdown.
 */
export function useNow(): number {
    return useSyncExternalStore(subscribe, snapshot, snapshot);
}

/** Seconds from `now` until an ISO time, never below zero; 0 for null. */
export function secondsBetween(now: number, iso: string | null): number {
    return iso === null
        ? 0
        : Math.max(0, Math.round((Date.parse(iso) - now) / 1000));
}
