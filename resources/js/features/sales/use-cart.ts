import { router } from '@inertiajs/react';
import { useState } from 'react';

import merchant from '@/routes/merchant';

import type { CartItem } from './cart-line-card';
import type { CatalogItem, SaleDetails } from './types';
import { useSaleNavigation } from './use-sale-navigation';

/**
 * The cart being built in «بيع جديد · السلة» (MW-1.2): adding a product found (or scanned) again raises its quantity
 * up to the branch's stock; «متابعة إلى الزبون» saves it as a new sale, or as the edited sale's cart.
 */
export function useCart(session: string | null, initial: CartItem[]) {
    const { branchQuery } = useSaleNavigation();
    const [items, setItems] = useState<CartItem[]>(initial);
    const [processing, setProcessing] = useState(false);

    const add = (found: CatalogItem) =>
        setItems((current) =>
            current.some((item) => item.variant === found.public_id)
                ? current.map((item) =>
                      item.variant === found.public_id
                          ? {
                                ...item,
                                quantity: Math.min(
                                    item.quantity + 1,
                                    found.available,
                                ),
                            }
                          : item,
                  )
                : [
                      ...current,
                      {
                          variant: found.public_id,
                          name: found.name,
                          options: found.options,
                          sku: found.sku,
                          category: found.category,
                          image: found.image,
                          unit_amount: found.unit_amount,
                          quantity: 1,
                          available: found.available,
                      },
                  ],
        );

    const submit = () => {
        const lines = items.map((item) => ({
            variant: item.variant,
            quantity: item.quantity,
        }));
        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        };

        if (session === null) {
            router.post(
                merchant.sales.store.url(),
                { lines, ...branchQuery },
                options,
            );
        } else {
            router.put(
                merchant.sales.cart.update.url(session),
                { lines },
                options,
            );
        }
    };

    return {
        items,
        processing,
        add,
        submit,
        total: items.reduce(
            (sum, item) => sum + item.unit_amount * item.quantity,
            0,
        ),
        count: items.reduce((sum, item) => sum + item.quantity, 0),
    };
}

/** A saved sale's lines as cart items, to edit the cart again («تعديل السلة»). */
export function cartOf(sale: SaleDetails): CartItem[] {
    return sale.lines.map((line) => ({
        ...line,
        name: line.name ?? '',
        available: null,
    }));
}
