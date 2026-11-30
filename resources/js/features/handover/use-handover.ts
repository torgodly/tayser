import { useHttp } from '@inertiajs/react';
import { useState } from 'react';

import merchant from '@/routes/merchant';

/** The order the window shows (FulfilmentPresenter::preview): allow-listed fields only. */
export type HandoverOrder = {
    public_id: string;
    reference: string | null;
    status: string;
    status_label: string;
    payment_type: 'installment' | 'cash';
    plan_months: number | null;
    cash_to_collect_amount: number | null;
    customer: { name: string; phone: string };
    branch: { name: string };
    items: { name: string; options: string | null; quantity: number }[];
    /** After the handover: the store's first transfer from the bank (YYYY-MM-DD), for an installment order. */
    first_transfer_on?: string | null;
};

export type HandoverRefusal = {
    reason: string;
    message: string;
    details: {
        attempts?: number;
        minutes?: number;
        branch?: string;
        reference?: string;
        product?: string;
        /** «تعذّر التسليم»: the order's status label. */
        status?: string;
    };
};

export type HandoverStep =
    | { name: 'entry'; error?: string }
    | { name: 'camera' }
    | { name: 'camera_unavailable' }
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
 * The MW-1.4 window's flow: enter (or scan) the code → preview the order → hand it over; another branch's ready order
 * can be transferred here first. A refusal (409) becomes its own step (wrong code, locked, another branch, not
 * ready); input errors (422) and network failures stay on the entry step.
 */
export function useHandover(networkError: string) {
    const [step, setStep] = useState<HandoverStep>({ name: 'entry' });
    const http = useHttp<{ code: string }, Response>({ code: '' });

    const send = (
        url: string,
        onOrder: (order: HandoverOrder) => void,
        code?: string,
    ) => {
        // A scanned code is sent before the state update lands, so it goes through the transform.
        http.transform((data) => (code === undefined ? data : { code }));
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
    const preview = () =>
        send(merchant.handover.preview.url(), (order) =>
            setStep({ name: 'preview', order }),
        );

    return {
        step,
        code: http.data.code,
        error: http.errors.code,
        processing: http.processing,
        setCode: (code: string) => http.setData('code', code),
        preview,
        /** A code read by the camera: fill it in and check it at once. */
        scanned: (code: string) => {
            http.setData('code', code);
            send(
                merchant.handover.preview.url(),
                (order) => setStep({ name: 'preview', order }),
                code,
            );
        },
        scan: () => setStep({ name: 'camera' }),
        cameraUnavailable: () => setStep({ name: 'camera_unavailable' }),
        transfer: () =>
            send(merchant.handover.transfer.url(), (order) =>
                setStep({ name: 'preview', order }),
            ),
        complete: () =>
            send(merchant.handover.store.url(), (order) =>
                setStep({ name: 'done', order }),
            ),
        restart: () => {
            // reset() goes back to the data of the last successful check, so the next window would open with that
            // order's code: clear it as well.
            http.reset();
            http.setData('code', '');
            http.clearErrors();
            setStep({ name: 'entry' });
        },
    };
}
