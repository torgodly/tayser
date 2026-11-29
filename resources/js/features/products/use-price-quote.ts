import type { FormDataType } from '@inertiajs/core';
import { useHttp } from '@inertiajs/react';
import { useRef, useState } from 'react';

const DELAY_MS = 350;

/**
 * A customer-price preview asked from the server's pricing a moment after the merchant stops typing (MW-2.1 / MW-2.2
 * «يراه الزبون …», MW-2.4 bundles); never computed here. `ask` is called from the fields' change handlers; `quote`
 * starts from what the page already had.
 */
export function usePriceQuote<TInput extends FormDataType<TInput>, TQuote>(
    url: string,
    initial: TQuote | null,
) {
    const [quote, setQuote] = useState<TQuote | null>(initial);
    const http = useHttp<TInput, TQuote>({} as TInput);
    const timer = useRef<number | undefined>(undefined);

    const ask = (input: TInput | null) => {
        window.clearTimeout(timer.current);

        if (input === null) {
            setQuote(null);

            return;
        }

        timer.current = window.setTimeout(() => {
            http.transform(() => input);
            http.post(url, {
                onSuccess: setQuote,
                onHttpException: () => {
                    setQuote(null);

                    return false;
                },
                onNetworkError: () => false,
            }).catch(() => undefined);
        }, DELAY_MS);
    };

    return { quote, ask, pending: http.processing };
}
