import type { FormDataConvertible } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

export type DecisionPayload = Record<string, FormDataConvertible>;

/**
 * Sends one decision of the MW-5 flow (accept, arrival, reject, confirm, supplier, handover, evidence) and keeps what
 * the server said: the field errors and refusals, and a failure to deliver it (a 5xx, MW-5.4 «تعذّر إرسال قرار الفحص»)
 * with the same payload kept for «إعادة المحاولة». A lost connection is the page's offline window.
 */
export function useDecision(url: string) {
    const form = useForm({});
    const [failed, setFailed] = useState<DecisionPayload | null>(null);
    const errors: Partial<Record<string, string>> = form.errors;

    const send = (data: DecisionPayload = {}) => {
        setFailed(null);
        form.clearErrors();
        form.transform(() => data);
        form.post(url, {
            preserveScroll: true,
            preserveState: true,
            forceFormData: Object.values(data).some(Array.isArray),
            onHttpException: () => {
                setFailed(data);

                return false;
            },
        });
    };

    return {
        send,
        processing: form.processing,
        /** The first message for a field, or a nested one (`photos.0`). */
        error: (field: string): string | undefined =>
            errors[field] ??
            Object.entries(errors).find(([key]) =>
                key.startsWith(`${field}.`),
            )?.[1],
        failed: failed !== null,
        retry: () => send(failed ?? {}),
        dismissFailure: () => setFailed(null),
    };
}

export type Decision = ReturnType<typeof useDecision>;
