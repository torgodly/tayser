import { ViewIcon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { TableCell, TableRow } from '@/components/ui/table';
import merchant from '@/routes/merchant';

import { HomeOrderStatus } from './home-order-status';
import type { HomeOrderRow } from './types';

/** One row of «طلبات اليوم»: reference, product over customer (wrapping), price or «—», status and the view link. */
export function HomeTodayOrderRow({
    order,
    showPrice,
}: {
    order: HomeOrderRow;
    showPrice: boolean;
}) {
    const { t } = useTranslation('home');

    return (
        <TableRow>
            <TableCell>
                <bdi>{order.reference}</bdi>
            </TableCell>
            <TableCell className="whitespace-normal">
                <span className="flex flex-col">
                    <span className="font-medium">
                        <bdi>{order.product}</bdi>
                    </span>
                    <span className="text-xs text-muted-foreground">
                        {order.customer}
                    </span>
                </span>
            </TableCell>
            <TableCell className="font-medium">
                {showPrice && order.amount !== null ? (
                    <MoneyText dirham={order.amount} />
                ) : (
                    t('orders.no_price')
                )}
            </TableCell>
            <TableCell>
                <HomeOrderStatus status={order.status} />
            </TableCell>
            <TableCell className="px-2 text-center xl:px-3.5">
                <Link
                    href={merchant.orders.url({
                        query: { order: order.public_id },
                    })}
                    aria-label={t('orders.view', {
                        reference: order.reference,
                    })}
                    className={buttonVariants({
                        variant: 'ghost',
                        size: 'icon-sm',
                    })}
                >
                    <Icon icon={ViewIcon} size="sm" />
                </Link>
            </TableCell>
        </TableRow>
    );
}
