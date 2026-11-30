import { ViewIcon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { TableCell, TableRow } from '@/components/ui/table';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import merchant from '@/routes/merchant';

import { HomeOrderStatus } from './home-order-status';
import type { HomeOrderRow } from './types';

/**
 * One row of «طلبات اليوم» (60 px): reference, product over customer (one line each, the full product name in a
 * tooltip), price or «—», status and the view link.
 */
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
            <TableCell>
                <span className="flex min-w-0 flex-col">
                    <Tooltip>
                        <TooltipTrigger
                            render={<span className="truncate font-medium" />}
                        >
                            <bdi>{order.product}</bdi>
                        </TooltipTrigger>
                        <TooltipContent>{order.product}</TooltipContent>
                    </Tooltip>
                    <span className="truncate text-xs text-muted-foreground">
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
