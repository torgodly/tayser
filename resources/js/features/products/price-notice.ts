import { createContext, use } from 'react';

import type { ProductPanel } from './use-products-url';

/**
 * A price change of more than 30% the server refused for confirmation (MW-2.0 «تنبيه سعر» 4103:43087): the save
 * closes, the list warns, and the merchant confirms it (the same request, confirmed), goes back to edit it, or leaves
 * it for later (nothing changes).
 */
export type PriceCheck = {
    publicId: string;
    name: string;
    /** The refused new price and the price it would replace, in dirham. */
    price: number;
    previous: number;
    panel: ProductPanel;
    url: string;
    data: Record<string, unknown>;
};

export type PriceNotice =
    | { kind: 'check'; check: PriceCheck }
    | { kind: 'updated'; name: string }
    | { kind: 'updated_many'; count: number };

/** Sets (or clears) the list's price notice; provided by ProductsScreen. */
export const PriceNoticeContext = createContext<
    (notice: PriceNotice | null) => void
>(() => undefined);

export function usePriceNotice(): (notice: PriceNotice | null) => void {
    return use(PriceNoticeContext);
}

/** A typed dinar amount ("3,750.00") in integer dirham, or null when blank or not a number. */
export function toDirham(value: string): number | null {
    const amount = Number(value.replaceAll(',', ''));

    return value.trim() === '' || Number.isNaN(amount)
        ? null
        : Math.round(amount * 1000);
}

/** Whether a save that the server refused was the large-price confirmation (its `large_price_change` error). */
export function isLargePriceRefusal(errors: Record<string, string>): boolean {
    return errors.large_price_change !== undefined;
}
