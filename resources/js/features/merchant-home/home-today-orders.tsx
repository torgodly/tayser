import { useTranslation } from 'react-i18next';

import { EmptyStatePreset } from '@/components/empty-state-preset';
import {
    Table,
    TableBody,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import merchant from '@/routes/merchant';

import { HomeCard } from './home-card';
import { HomeTodayOrderRow } from './home-today-order-row';
import type { HomeOrderRow } from './types';

/**
 * «طلبات اليوم» (MW-1.0 4103:40230): today's newest orders with the first product and the customer, the store's price
 * (a dash without money rights), a status tag and a view link; «كل الطلبات» opens the orders page. The product column
 * takes the room left and truncates its names, so the table fits its column at 1024 with 60 px rows.
 */
export function HomeTodayOrders({
    orders,
    showPrice,
}: {
    orders: { total: number; rows: HomeOrderRow[] };
    showPrice: boolean;
}) {
    const { t } = useTranslation('home');

    return (
        <HomeCard
            title={t('orders.title')}
            sub={t('orders.sub', { count: orders.total })}
            link={{ label: t('orders.link'), href: merchant.orders.url() }}
        >
            {orders.rows.length === 0 ? (
                <EmptyStatePreset
                    preset="list"
                    title={t('orders.empty_title')}
                    description={t('orders.empty_description')}
                />
            ) : (
                <div className="overflow-hidden rounded-[14px] border border-shell-card-border">
                    <Table className="table-fixed">
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-22 xl:w-27.5">
                                    {t('orders.order')}
                                </TableHead>
                                <TableHead>{t('orders.product')}</TableHead>
                                <TableHead className="w-24 xl:w-27.5">
                                    {t('orders.price')}
                                </TableHead>
                                <TableHead className="w-28 xl:w-32.5">
                                    {t('orders.status')}
                                </TableHead>
                                <TableHead className="w-12 xl:w-15">
                                    <span className="sr-only">
                                        {t('orders.actions')}
                                    </span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {orders.rows.map((order) => (
                                <HomeTodayOrderRow
                                    key={order.public_id}
                                    order={order}
                                    showPrice={showPrice}
                                />
                            ))}
                        </TableBody>
                    </Table>
                </div>
            )}
        </HomeCard>
    );
}
