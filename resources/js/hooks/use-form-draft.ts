import { useEffect } from 'react';

export type DraftData = Record<string, string | number | boolean | null>;

/** Fields that never leave memory: secrets and one-time codes. */
const SECRET_FIELD = /password|code|token|otp/i;

const PREFIX = 'tayser.draft.';

/** The non-secret fields of a form, the only ones a draft keeps. */
export function draftable(data: DraftData): DraftData {
    return Object.fromEntries(
        Object.entries(data).filter(([field]) => !SECRET_FIELD.test(field)),
    );
}

/**
 * The saved draft merged over the defaults; use it as the form's initial data. Storage can
 * be unavailable (private mode, SSR): the defaults are returned then.
 */
export function readFormDraft<T extends DraftData>(
    key: string,
    defaults: T,
): T {
    if (typeof window === 'undefined') {
        return defaults;
    }

    try {
        const raw = window.sessionStorage.getItem(PREFIX + key);

        return raw === null
            ? defaults
            : { ...defaults, ...draftable(JSON.parse(raw) as DraftData) };
    } catch {
        return defaults;
    }
}

/**
 * Keeps a form's unsaved, non-secret input in this tab's sessionStorage, so a session that
 * ends while idle loses no work (ADR 0003 §5). Returns `clear`, to call after a successful submit.
 */
export function useSaveFormDraft(key: string, data: DraftData): () => void {
    useEffect(() => {
        try {
            window.sessionStorage.setItem(
                PREFIX + key,
                JSON.stringify(draftable(data)),
            );
        } catch {
            // Storage is full or disabled; a draft is a convenience, the form still works.
        }
    }, [key, data]);

    return () => {
        try {
            window.sessionStorage.removeItem(PREFIX + key);
        } catch {
            // Storage is disabled, so nothing was stored.
        }
    };
}
