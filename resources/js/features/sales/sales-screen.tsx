import { AddCircleIcon, ShoppingCart01Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { PanelPage } from '@/components/panel-page';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';

import { CartSheet } from './cart-sheet';
import { SalePanel } from './sale-panel';
import { SalePoller } from './sale-poller';
import { SalesKpis } from './sales-kpis';
import { SalesTable } from './sales-table';
import type { SaleDetails, SalesPageProps } from './types';
import { useSaleNavigation } from './use-sale-navigation';

const waitsOnCustomer = (sale: SaleDetails | null) =>
    sale !== null &&
    (sale.status === 'awaiting_customer' ||
        (sale.status === 'cart' &&
            sale.outcome === null &&
            sale.link_code !== null));

/**
 * MW-1.2 «بيع جديد» (4103:43817): today's in-store sales at the branch with their KPIs; «ابدأ بيعاً جديداً» opens the
 * cart, and a sale opens its panel (link the customer, then each outcome). While the customer is being linked or is
 * confirming, the page polls so their answer shows up.
 */
export function SalesScreen({
    branch,
    counts,
    sessions,
    current,
}: SalesPageProps) {
    const { t } = useTranslation('sales');
    const navigation = useSaleNavigation();
    const [cartOpen, setCartOpen] = useState(false);
    const [lastPhone, setLastPhone] = useState<string | null>(null);
    const newSale = () => {
        if (current !== null) {
            navigation.close();
        }

        setCartOpen(true);
    };

    return (
        <PanelPage
            title={t('title')}
            icon={ShoppingCart01Icon}
            description={t('description', { branch: branch.name })}
            actions={
                <Button variant="outline" onClick={newSale}>
                    <Icon icon={AddCircleIcon} />
                    {t('start')}
                </Button>
            }
        >
            <SalesKpis counts={counts} branch={branch.name} />
            <SalesTable
                sessions={sessions}
                counts={counts}
                onOpen={navigation.open}
            />
            {cartOpen && current === null && (
                <CartSheet
                    session={null}
                    initial={[]}
                    onClose={() => setCartOpen(false)}
                />
            )}
            {current !== null && (
                <SalePanel
                    key={`${current.public_id}:${current.status}:${current.outcome ?? ''}`}
                    sale={current}
                    lastPhone={lastPhone}
                    onPhone={setLastPhone}
                    onNewSale={newSale}
                    onClose={() => {
                        setCartOpen(false);
                        navigation.close();
                    }}
                />
            )}
            {waitsOnCustomer(current) && <SalePoller />}
        </PanelPage>
    );
}
