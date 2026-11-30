import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DataTableStateRows } from '@/components/data-table-state-rows';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import { Table, TableBody } from '@/components/ui/table';
import { useUrlQuery } from '@/hooks/use-url-query';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { BulkBar, type BulkKind } from './bulk-bar';
import type { PriceCheck } from './price-notice';
import { ProductRow } from './product-row';
import { ProductsNoResults } from './products-no-results';
import { ProductsTableHead } from './products-table-head';
import type { ProductsPageProps } from './types';
import { useListLoading } from '@/hooks/use-list-loading';
import { useProductFilters } from './use-product-filters';

const ONLY = ['products', 'filters'];

/**
 * The MW-2.0 Data Table (4103:41375): search by name or SKU, the category, branch and status chips with the result
 * count, the selection bar with the bulk actions, the rows (fixed Figma widths) and the pagination. Skeleton rows
 * while a filter reloads; «لا نتائج» right under the filters when nothing matches.
 */
export function ProductsTable({
    page,
    check,
    onEdit,
    onBulk,
}: {
    page: ProductsPageProps;
    check: PriceCheck | null;
    onEdit: (publicId: string) => void;
    onBulk: (action: BulkKind, publicIds: string[]) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const { data: rows, meta } = page.products;
    const [selected, setSelected] = useState<string[]>([]);
    const loading = useListLoading('products');
    const filters = useProductFilters(page);
    const sortBy = useUrlQuery({
        url: merchant.products.url(),
        query: filters.query,
        only: ONLY,
    });
    const manage = page.can.manage;
    const visible = rows.filter((row) => selected.includes(row.public_id));
    const toggle = (publicId: string, on: boolean) =>
        setSelected(
            on
                ? [...selected, publicId]
                : selected.filter((id) => id !== publicId),
        );
    const empty = !loading && rows.length === 0;

    return (
        <section
            aria-label={t('table.label')}
            className="overflow-hidden rounded-xl border border-shell-card-border bg-shell-card"
        >
            <FilterBar
                url={merchant.products.url()}
                query={filters.query}
                only={ONLY}
                searchPlaceholder={t('table.search')}
                filters={filters.chips}
                moreFilters={filters.more}
                summary={t(
                    `table.count_${page.filters.search === null ? (page.filters.tab === 'archived' ? 'archived' : 'all') : 'results'}`,
                    {
                        count: meta.total,
                        formatted: formatNumber(meta.total, i18n.language),
                    },
                )}
            />
            {manage && visible.length > 0 && (
                <BulkBar
                    rows={visible}
                    onClear={() => setSelected([])}
                    onAction={(action) =>
                        onBulk(
                            action,
                            visible.map((row) => row.public_id),
                        )
                    }
                />
            )}
            {empty ? (
                <ProductsNoResults search={page.filters.search} />
            ) : (
                <Table
                    aria-label={t('table.label')}
                    className="min-w-160 table-fixed"
                >
                    <ProductsTableHead
                        editable={manage}
                        sort={page.filters.sort}
                        onSort={(sort) => sortBy({ sort, page: null })}
                        selection={
                            manage
                                ? {
                                      all:
                                          rows.length > 0 &&
                                          visible.length === rows.length,
                                      some:
                                          visible.length > 0 &&
                                          visible.length < rows.length,
                                      toggle: (on) =>
                                          setSelected(
                                              on
                                                  ? rows.map(
                                                        (row) => row.public_id,
                                                    )
                                                  : [],
                                          ),
                                  }
                                : null
                        }
                    />
                    <TableBody>
                        {loading && (
                            <DataTableStateRows
                                columns={manage ? 8 : 6}
                                loading
                                loadingRows={8}
                                empty={null}
                            />
                        )}
                        {!loading &&
                            rows.map((row) => (
                                <ProductRow
                                    key={row.public_id}
                                    row={row}
                                    selected={
                                        manage
                                            ? selected.includes(row.public_id)
                                            : null
                                    }
                                    lowBasis={
                                        page.filters.tab === 'running_low'
                                    }
                                    pendingPrice={
                                        check?.publicId === row.public_id
                                            ? check.price
                                            : null
                                    }
                                    onSelect={(on) => toggle(row.public_id, on)}
                                    onEdit={
                                        manage
                                            ? () => onEdit(row.public_id)
                                            : null
                                    }
                                    onRestore={
                                        manage
                                            ? () =>
                                                  router.post(
                                                      merchant.products.restore.store.url(
                                                          row.public_id,
                                                      ),
                                                      {},
                                                      { preserveScroll: true },
                                                  )
                                            : null
                                    }
                                />
                            ))}
                    </TableBody>
                </Table>
            )}
            {meta.total > 0 && (
                <div className="px-3 py-1">
                    <ServerPagination
                        meta={meta}
                        url={merchant.products.url()}
                        query={filters.query}
                        only={ONLY}
                        noun=""
                        summaryAt="start"
                    />
                </div>
            )}
        </section>
    );
}
