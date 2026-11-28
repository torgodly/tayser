import { useEffect } from 'react';

export type DraftData = Record<string, string | number | boolean | null>;

/**
 * A backstop for the allow-list: fields that must never reach storage even if a form lists
 * them by mistake (secrets, one-time codes, and restricted personal or account data).
 */
const NEVER_STORED =
    /password|code|token|otp|secret|national|salary|iban|account|card|cvv/i;

const PREFIX = 'tayser.draft.';

/** Only the allow-listed fields of a form, minus anything that must never be stored. */
export function draftable(
    data: DraftData,
    allowedFields: readonly string[],
): DraftData {
    return Object.fromEntries(
        Object.entries(data).filter(
            ([field]) =>
                allowedFields.includes(field) && !NEVER_STORED.test(field),
        ),
    );
}

/**
 * The saved draft merged over the defaults; use it as the form's initial data. Storage can
 * be unavailable (private mode, SSR): the defaults are returned then.
 */
export function readFormDraft<T extends DraftData>(
    key: string,
    defaults: T,
    allowedFields: readonly string[],
): T {
    if (typeof window === 'undefined') {
        return defaults;
    }

    try {
        const raw = window.sessionStorage.getItem(PREFIX + key);

        return raw === null
            ? defaults
            : {
                  ...defaults,
                  ...draftable(JSON.parse(raw) as DraftData, allowedFields),
              };
    } catch {
        return defaults;
    }
}

/**
 * Keeps a form's unsaved input for the allow-listed fields in this tab's sessionStorage, so a
 * session that ends while idle loses no work (ADR 0003 §5). Returns `clear`, to call after a
 * successful submit.
 */
export function useSaveFormDraft(
    key: string,
    data: DraftData,
    allowedFields: readonly string[],
): () => void {
    useEffect(() => {
        try {
            window.sessionStorage.setItem(
                PREFIX + key,
                JSON.stringify(draftable(data, allowedFields)),
            );
        } catch {
            // Storage is full or disabled; a draft is a convenience, the form still works.
        }
    }, [key, data, allowedFields]);

    return () => {
        try {
            window.sessionStorage.removeItem(PREFIX + key);
        } catch {
            // Storage is disabled, so nothing was stored.
        }
    };
}
