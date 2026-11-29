import { useHttp } from '@inertiajs/react';
import { useState } from 'react';

import merchant from '@/routes/merchant';

/** The order the window shows (FulfilmentPresenter::preview): allow-listed fields only. */
export type HandoverOrder = {
    public_id: string;
    reference: string | null;
    status_label: string;
    payment_type: 'installment' | 'cash';
    plan_months: number | null;
    cash_to_collect_amount: number | null;
    customer: { name: string; phone: string };
    branch: { name: string };
    items: { name: string; options: string | null; quantity: number }[];
};

export type HandoverRefusal = {
    reason: string;
    message: string;
    details: { attempts?: number; minutes?: number; branch?: string };
};

export type HandoverStep =
    | { name: 'entry'; error?: string }
    | { name: 'preview'; order: HandoverOrder }
    | { name: 'done'; order: HandoverOrder }
    | { name: 'refused'; refusal: HandoverRefusal };

type Response = { order: HandoverOrder };

function parseRefusal(data: unknown): HandoverRefusal | null {
    if (typeof data !== 'string') {
        return null;
    }

    try {
        const parsed: unknown = JSON.parse(data);

        return typeof parsed === 'object' &&
            parsed !== null &&
            'reason' in parsed
            ? (parsed as HandoverRefusal)
            : null;
    } catch {
        return null;
    }
}

/**
 * The MW-1.4 window's flow: enter the code → preview the order → hand it over; a refusal (409) becomes its own step
 * (wrong code, locked, another branch, not ready). Input errors (422) stay on the entry step.
 */
export function useHandover(networkError: string) {
    const [step, setStep] = useState<HandoverStep>({ name: 'entry' });
    const http = useHttp<{ code: string }, Response>({ code: '' });

    const send = (url: string, onOrder: (order: HandoverOrder) => void) => {
        http.post(url, {
            onSuccess: (response) => onOrder(response.order),
            onHttpException: (response) => {
                const refusal = parseRefusal(response.data);
                setStep(
                    refusal === null
                        ? { name: 'entry', error: networkError }
                        : { name: 'refused', refusal },
                );

                return false;
            },
            onNetworkError: () => {
                setStep({ name: 'entry', error: networkError });

                return false;
            },
        }).catch(() => undefined);
    };

    return {
        step,
        code: http.data.code,
        error: http.errors.code,
        processing: http.processing,
        setCode: (code: string) => http.setData('code', code),
        preview: () =>
            send(merchant.handover.preview.url(), (order) =>
                setStep({ name: 'preview', order }),
            ),
        complete: () =>
            send(merchant.handover.store.url(), (order) =>
                setStep({ name: 'done', order }),
            ),
        restart: () => {
            http.reset();
            http.clearErrors();
            setStep({ name: 'entry' });
        },
    };
}
