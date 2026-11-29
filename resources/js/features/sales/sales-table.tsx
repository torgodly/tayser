import { Search01Icon, ViewIcon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { EmptyStatePreset } from '@/components/empty-state-preset';
import { MoneyText } from '@/components/money-text';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate, formatNumber } from '@/lib/format';

import { SaleStatusBadge } from './sale-status-badge';
import type { SaleRow, SalesPageProps } from './types';

const matches = (row: SaleRow, term: string) =>
    [
        row.reference,
        row.customer?.name ?? '',
        row.customer?.phone ?? '',
        ...row.items.names,
    ]
        .join(' ')
        .toLowerCase()
        .replaceAll(' ', '')
        .includes(term.toLowerCase().replaceAll(' ', ''));

/**
 * Today's in-store sales (MW-1.2 4103:43817): search by sale number, customer or phone, then each sale with its
 * products, customer (abbreviated name, masked phone), amount, start time and status; a row opens its panel.
 */
export function SalesTable({
    sessions,
    counts,
    onOpen,
}: {
    sessions: SaleRow[];
    counts: SalesPageProps['counts'];
    onOpen: (session: string) => void;
}) {
    const { t, i18n } = useTranslation('sales');
    const locale = i18n.language;
    const [search, setSearch] = useState('');
    const rows =
        search.trim() === ''
            ? sessions
            : sessions.filter((row) => matches(row, search.trim()));

    return (
        <section
            aria-label={t('title')}
            className="overflow-hidden rounded-xl border border-shell-card-border bg-shell-card"
        >
            <div className="flex flex-wrap items-center gap-3 border-b border-border-subtle px-5 py-3.5">
                <InputGroup className="max-w-md flex-1">
                    <InputGroupAddon>
                        <Icon icon={Search01Icon} />
                    </InputGroupAddon>
                    <InputGroupInput
                        type="search"
                        aria-label={t('table.search')}
                        placeholder={t('table.search')}
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                    />
                </InputGroup>
                <p className="ms-auto text-xs text-muted-foreground">
                    {t('table.summary', {
                        open: formatNumber(counts.open, locale),
                        today: formatNumber(counts.today, locale),
                    })}
                </p>
            </div>
            {rows.length === 0 ? (
                <EmptyStatePreset
                    preset={sessions.length === 0 ? 'list' : 'no_results'}
                    title={t(
                        sessions.length === 0
                            ? 'table.empty_title'
                            : 'table.no_results_title',
                    )}
                    description={t(
                        sessions.length === 0
                            ? 'table.empty_description'
                            : 'table.no_results_description',
                    )}
                />
            ) : (
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('table.session')}</TableHead>
                            <TableHead>{t('table.customer')}</TableHead>
                            <TableHead className="w-37.5">
                                {t('table.amount')}
                            </TableHead>
                            <TableHead className="w-32.5">
                                {t('table.started')}
                            </TableHead>
                            <TableHead className="w-37.5">
                                {t('table.status')}
                            </TableHead>
                            <TableHead className="w-16">
                                <span className="sr-only">
                                    {t('table.actions')}
                                </span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {rows.map((row) => (
                            <TableRow key={row.public_id} className="h-16">
                                <TableCell>
                                    <span className="flex flex-col">
                                        <bdi className="font-medium">
                                            {row.reference}
                                        </bdi>
                                        <span className="text-xs text-muted-foreground">
                                            {[
                                                t('table.items', {
                                                    count: row.items.count,
                                                }),
                                                ...row.items.names,
                                            ].join(' · ')}
                                        </span>
                                    </span>
                                </TableCell>
                                <TableCell>
                                    <span className="flex items-center gap-2.5">
                                        <Avatar size="sm">
                                            <AvatarFallback>
                                                {(
                                                    row.customer?.name ??
                                                    t('customer_fallback')
                                                ).slice(0, 1)}
                                            </AvatarFallback>
                                        </Avatar>
                                        <span className="flex flex-col">
                                            <span className="font-medium">
                                                {row.customer?.name ??
                                                    t('table.not_linked')}
                                            </span>
                                            {row.customer !== null && (
                                                <bdi
                                                    dir="ltr"
                                                    className="text-xs text-muted-foreground"
                                                >
                                                    {row.customer.phone}
                                                </bdi>
                                            )}
                                        </span>
                                    </span>
                                </TableCell>
                                <TableCell className="font-medium">
                                    <MoneyText dirham={row.amount} />
                                </TableCell>
                                <TableCell>
                                    {formatDate(row.created_at, locale, {
                                        timeStyle: 'short',
                                    })}
                                </TableCell>
                                <TableCell>
                                    <SaleStatusBadge status={row.status} />
                                </TableCell>
                                <TableCell className="text-center">
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label={t('table.open', {
                                            reference: row.reference,
                                        })}
                                        onClick={() => onOpen(row.public_id)}
                                    >
                                        <Icon icon={ViewIcon} size="sm" />
                                    </Button>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </section>
    );
}
