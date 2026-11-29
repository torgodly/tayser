import type { RowSelectionState } from '@tanstack/react-table';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DataTable } from '@/components/data-table';
import { EmptyStatePreset } from '@/components/empty-state-preset';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import { useListLoading } from '@/hooks/use-list-loading';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { orderColumns, type OrderRowAction } from './order-columns';
import { OrdersBulkBar } from './orders-bulk-bar';
import type { OrderRow, OrdersPageProps } from './types';
import { LIST_PROPS } from './use-orders-url';
import { useOrderFilters } from './use-order-filters';

/**
 * The MW-3.0 Data Table (4147:60944): search by order number or customer name, the branch, «الاستلام» and period chips
 * (more behind «+») with the result line at the inline end («3 جديدة»), the bulk bar once rows are selected, the rows
 * (skeletons while a filter reloads; «لا طلبات جديدة الآن» or «لا يوجد طلب بهذا الرقم») and server pagination.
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
    const searching = page.filters.search !== null;
    const empty = searching
        ? 'no_results_'
        : [null, 'new', 'needs_action'].includes(page.filters.status)
          ? ''
          : 'tab_';

    return (
        <section
            aria-label={t('table.label')}
            className="overflow-hidden rounded-2xl border border-shell-card-border bg-shell-card"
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
                summary={t(`table.count_${page.filters.status ?? 'all'}`, {
                    count: meta.total,
                    formatted: formatNumber(meta.total, i18n.language),
                })}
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
                    onAction,
                })}
                getRowId={(row) => row.public_id}
                getRowLabel={(row) => row.reference}
                selectable
                caption={t('table.label')}
                loading={loading}
                loadingRows={5}
                rowSelection={selection}
                onRowSelectionChange={setSelection}
                empty={
                    <EmptyStatePreset
                        preset={searching ? 'no_results' : 'list'}
                        title={t(`empty.${empty}title`)}
                        description={t(`empty.${empty}description`)}
                    />
                }
            />
            {meta.total > 0 && (
                <div className="px-3 py-1">
                    <ServerPagination
                        meta={meta}
                        url={merchant.orders.url()}
                        query={filters.query}
                        only={LIST_PROPS}
                        noun={t('table.noun')}
                    />
                </div>
            )}
        </section>
    );
}
