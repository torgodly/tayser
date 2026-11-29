import { BarcodeScanIcon } from '@hugeicons/core-free-icons';
import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';

import { CartLineCard, type CartItem } from './cart-line-card';
import { CartSearch } from './cart-search';
import { useCart } from './use-cart';

type CartSheetProps = {
    /** The sale being edited; null starts a new one. */
    session: string | null;
    initial: CartItem[];
    onClose: () => void;
};

/**
 * «بيع جديد · السلة» (MW-1.2 4113:18228, empty 4132:43922): search or scan to add eligible products, «السلة · منتج
 * واحد» (Heading/SM, pt16 pb8), the products, the totals (the customer picks the plan in their app), then «متابعة إلى
 * الزبون» saves the cart and links the customer.
 */
export function CartSheet({ session, initial, onClose }: CartSheetProps) {
    const { t } = useTranslation('sales');
    const cart = useCart(session, initial);
    const error = Object.values(usePage().props.errors)[0];

    return (
        <DetailSheet
            variant="flow"
            title={t('cart.title')}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            <CartSearch onAdd={cart.add} />
            {cart.items.length === 0 ? (
                <EmptyState
                    icon={BarcodeScanIcon}
                    title={t('cart.empty_title')}
                    description={t('cart.empty_description')}
                />
            ) : (
                <>
                    <h3 className="pt-4 pb-2 text-lg font-bold text-foreground">
                        {t('cart.heading', { count: cart.count })}
                    </h3>
                    <ul className="flex flex-col gap-3">
                        {cart.items.map((item) => (
                            <CartLineCard key={item.variant} item={item} />
                        ))}
                    </ul>
                    <SummaryList
                        entries={[
                            {
                                id: 'products',
                                label: t('cart.products'),
                                value: <MoneyText dirham={cart.total} />,
                            },
                            {
                                id: 'plan',
                                label: t('cart.plan'),
                                value: t('cart.plan_value'),
                            },
                            {
                                id: 'total',
                                label: t('cart.total'),
                                value: <MoneyText dirham={cart.total} />,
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
                    <Button
                        size="xl"
                        onClick={cart.submit}
                        loading={cart.processing}
                    >
                        {t('cart.continue')}
                    </Button>
                </>
            )}
        </DetailSheet>
    );
}
