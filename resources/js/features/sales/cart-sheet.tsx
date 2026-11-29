import { BarCode01Icon } from '@hugeicons/core-free-icons';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { CartLineCard, type CartItem } from './cart-line-card';
import { CartSearch } from './cart-search';
import { useSaleNavigation } from './use-sale-navigation';

type CartSheetProps = {
    /** The sale being edited; null starts a new one. */
    session: string | null;
    initial: CartItem[];
    onClose: () => void;
};

/**
 * «بيع جديد · السلة» (MW-1.2 4113:18228, empty 4132:43922): search or scan to add eligible products, adjust quantities,
 * the totals (the customer picks the plan in their app), then «متابعة إلى الزبون» saves the cart and links the customer.
 */
export function CartSheet({ session, initial, onClose }: CartSheetProps) {
    const { t } = useTranslation('sales');
    const { branchQuery } = useSaleNavigation();
    const [items, setItems] = useState<CartItem[]>(initial);
    const [processing, setProcessing] = useState(false);
    const error = Object.values(usePage().props.errors)[0];
    const total = items.reduce(
        (sum, item) => sum + item.unit_amount * item.quantity,
        0,
    );
    const count = items.reduce((sum, item) => sum + item.quantity, 0);
    const setQuantity = (variant: string, quantity: number) =>
        setItems((current) =>
            quantity <= 0
                ? current.filter((item) => item.variant !== variant)
                : current.map((item) =>
                      item.variant === variant ? { ...item, quantity } : item,
                  ),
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

    return (
        <DetailSheet
            title={t('cart.title')}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            <CartSearch
                onAdd={(found) =>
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
                                      unit_amount: found.unit_amount,
                                      quantity: 1,
                                      available: found.available,
                                  },
                              ],
                    )
                }
            />
            {items.length === 0 ? (
                <EmptyState
                    icon={BarCode01Icon}
                    title={t('cart.empty_title')}
                    description={t('cart.empty_description')}
                />
            ) : (
                <>
                    <h3 className="pt-2 text-base font-bold text-foreground">
                        {t('cart.heading', { count })}
                    </h3>
                    <ul className="flex flex-col gap-3">
                        {items.map((item) => (
                            <CartLineCard
                                key={item.variant}
                                item={item}
                                onQuantity={(quantity) =>
                                    setQuantity(item.variant, quantity)
                                }
                            />
                        ))}
                    </ul>
                    <SummaryList
                        entries={[
                            {
                                id: 'products',
                                label: t('cart.products'),
                                value: <MoneyText dirham={total} />,
                            },
                            {
                                id: 'plan',
                                label: t('cart.plan'),
                                value: t('cart.plan_value'),
                            },
                            {
                                id: 'total',
                                label: t('cart.total'),
                                value: <MoneyText dirham={total} />,
                            },
                        ]}
                    />
                    {error !== undefined && (
                        <p
                            role="alert"
                            className="text-sm text-destructive-subtle-foreground"
                        >
                            {error}
                        </p>
                    )}
                    <Button size="xl" onClick={submit} loading={processing}>
                        {t('cart.continue')}
                    </Button>
                </>
            )}
        </DetailSheet>
    );
}
