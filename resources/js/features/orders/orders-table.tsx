import type { RowSelectionState } from '@tanstack/react-table';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DataTable } from '@/components/data-table';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import { Skeleton } from '@/components/ui/skeleton';
import { useListLoading } from '@/hooks/use-list-loading';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { orderColumns, type OrderRowAction } from './order-columns';
import { OrdersBulkBar } from './orders-bulk-bar';
import { OrdersEmpty } from './orders-empty';
import type { OrderRow, OrdersPageProps } from './types';
import { LIST_PROPS } from './use-orders-url';
import { useOrderFilters } from './use-order-filters';

/**
 * The MW-3.0 Data Table (4147:60944, radius 16): search by order number or customer name, the branch, «الاستلام» and
 * period chips (more behind «+») with the result line at the inline end («3 جديدة»), the bulk bar once rows are
 * selected, the rows at fixed widths (skeletons while a filter or tab reloads, the result line too, so it never shows
 * the previous tab's count) and server pagination. With no rows only the
 * centred Empty State shows (4147:63259 package icon, 4147:65240 search), without header, count or pager.
 */
export function OrdersTable({
    page,
    onAction,
}: {
    page: OrdersPageProps;
    onAction: (action: OrderRowAction, order: OrderRow) => void;
}) {
    const { t, i18n } = useTranslation('orders');
    const [selection, setSelection] = useState<RowSelectionState>({});
    const loading = useListLoading('orders');
    const filters = useOrderFilters(page);
    const { data: rows, meta } = page.orders;
    const selected = rows.filter((row) => selection[row.public_id] === true);
    const count = page.filters.recent === null ? '' : `_${page.filters.recent}`;

    return (
        <section
            aria-label={t('table.label')}
            className="overflow-hidden rounded-xl border border-shell-card-border bg-shell-card"
        >
            <FilterBar
                url={merchant.orders.url()}
                query={filters.query}
                only={LIST_PROPS}
                searchPlaceholder={t('table.search')}
                filters={filters.chips}
                moreFilters={filters.more}
                period={{
                    label: t('filters.period'),
                    allLabel: t('filters.all'),
                }}
                summary={
                    loading ? (
                        <Skeleton className="h-4 w-20" />
                    ) : meta.total === 0 ? undefined : (
                        t(
                            `table.count_${page.filters.status ?? 'all'}${count}`,
                            {
                                count: meta.total,
                                formatted: formatNumber(
                                    meta.total,
                                    i18n.language,
                                ),
                            },
                        )
                    )
                }
            />
            {selected.length > 0 && (
                <OrdersBulkBar
                    selected={selected}
                    canRespond={page.can.respond}
                    onClear={() => setSelection({})}
                />
            )}
            <DataTable
                data={rows}
                columns={orderColumns(t, {
                    canRespond: page.can.respond,
                    canTransfer: page.branches.length > 1,
                    showBranch:
                        page.branch === null && page.branches.length > 1,
                    onAction,
                })}
                getRowId={(row) => row.public_id}
                getRowLabel={(row) => row.reference}
                selectable
                fixed
                caption={t('table.label')}
                loading={loading}
                loadingRows={5}
                rowSelection={selection}
                onRowSelectionChange={setSelection}
                empty={<OrdersEmpty filters={page.filters} />}
            />
            {meta.total > 0 && !loading && (
                <div className="px-3 py-1">
                    <ServerPagination
                        meta={meta}
                        url={merchant.orders.url()}
                        query={filters.query}
                        only={LIST_PROPS}
                        noun=""
                    />
                </div>
            )}
        </section>
    );
}
