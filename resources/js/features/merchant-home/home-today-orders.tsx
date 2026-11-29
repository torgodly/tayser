import { ViewIcon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { EmptyStatePreset } from '@/components/empty-state-preset';
import { MoneyText } from '@/components/money-text';
import { toneOf } from '@/components/status-tones';
import { Badge } from '@/components/ui/badge';
import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import merchant from '@/routes/merchant';

import { HomeCard } from './home-card';
import type { HomeOrderRow } from './types';

const badgeTones = {
    new: 'warning',
    ready: 'success',
    with_driver: 'info',
} as const;

const canonicalTones = {
    draft: 'neutral',
    in_progress: 'info',
    in_review: 'warning',
    completed: 'success',
    blocked: 'danger',
    neutral: 'neutral',
} as const;

function StatusTag({ status }: { status: string }) {
    const { t } = useTranslation(['home', 'statuses']);
    const tone =
        badgeTones[status as keyof typeof badgeTones] ??
        canonicalTones[toneOf('order_status', status)];

    return (
        <Badge tone={tone} className="h-5.5 rounded-md ps-3 pe-2.5">
            {t([
                `home:orders.statuses.${status}`,
                `statuses:order_status.${status}`,
            ])}
        </Badge>
    );
}

/**
 * «طلبات اليوم» (MW-1.0 4103:40230): today's newest orders with the first product and the customer, the store's price
 * (hidden without money rights), a status tag and a view link; «كل الطلبات» opens the orders page.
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
            className="flex-1"
        >
            {orders.rows.length === 0 ? (
                <EmptyStatePreset
                    preset="list"
                    title={t('orders.empty_title')}
                    description={t('orders.empty_description')}
                />
            ) : (
                <div className="overflow-hidden rounded-[14px] border border-shell-card-border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-27.5">
                                    {t('orders.order')}
                                </TableHead>
                                <TableHead>{t('orders.product')}</TableHead>
                                <TableHead className="w-27.5">
                                    {t('orders.price')}
                                </TableHead>
                                <TableHead className="w-32.5">
                                    {t('orders.status')}
                                </TableHead>
                                <TableHead className="w-15">
                                    <span className="sr-only">
                                        {t('orders.actions')}
                                    </span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {orders.rows.map((order) => (
                                <TableRow key={order.public_id}>
                                    <TableCell>
                                        <bdi>{order.reference}</bdi>
                                    </TableCell>
                                    <TableCell>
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
                                            '—'
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        <StatusTag status={order.status} />
                                    </TableCell>
                                    <TableCell className="px-3.5 text-center">
                                        <Link
                                            href={merchant.orders.url({
                                                query: {
                                                    order: order.public_id,
                                                },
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
                            ))}
                        </TableBody>
                    </Table>
                </div>
            )}
        </HomeCard>
    );
}
