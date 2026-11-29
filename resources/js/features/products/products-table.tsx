import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DataTableStateRows } from '@/components/data-table-state-rows';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import { Table, TableBody } from '@/components/ui/table';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { BulkBar } from './bulk-bar';
import { ProductRow } from './product-row';
import { ProductsNoResults } from './products-no-results';
import { ProductsTableHead } from './products-table-head';
import type { ProductsPageProps } from './types';
import { useListLoading } from '@/hooks/use-list-loading';
import { useProductFilters } from './use-product-filters';

const ONLY = ['products', 'filters'];

/**
 * The MW-2.0 Data Table (4103:41375): search by name or SKU, the category, branch (owner) and status chips with the
 * result count, the selection bar with the bulk actions, the rows and the pagination. Skeleton rows while a filter
 * reloads; «لا نتائج» when nothing matches.
 */
export function ProductsTable({
    page,
    onEdit,
    onBulk,
}: {
    page: ProductsPageProps;
    onEdit: (publicId: string) => void;
    onBulk: (action: 'hide' | 'price', publicIds: string[]) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const { data: rows, meta } = page.products;
    const [selected, setSelected] = useState<string[]>([]);
    const loading = useListLoading('products');
    const filters = useProductFilters(page);
    const manage = page.can.manage;
    const visible = rows.filter((row) => selected.includes(row.public_id));
    const toggle = (publicId: string, on: boolean) =>
        setSelected(
            on
                ? [...selected, publicId]
                : selected.filter((id) => id !== publicId),
        );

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
                    count={visible.length}
                    onClear={() => setSelected([])}
                    onHide={() =>
                        onBulk(
                            'hide',
                            visible.map((row) => row.public_id),
                        )
                    }
                    onPrice={() =>
                        onBulk(
                            'price',
                            visible.map((row) => row.public_id),
                        )
                    }
                />
            )}
            <Table aria-label={t('table.label')}>
                <ProductsTableHead
                    editable={manage}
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
                                              ? rows.map((row) => row.public_id)
                                              : [],
                                      ),
                              }
                            : null
                    }
                />
                <TableBody>
                    {(loading || rows.length === 0) && (
                        <DataTableStateRows
                            columns={manage ? 8 : 6}
                            loading={loading}
                            loadingRows={8}
                            empty={
                                <ProductsNoResults
                                    search={page.filters.search}
                                />
                            }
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
                                onSelect={(on) => toggle(row.public_id, on)}
                                onEdit={
                                    manage ? () => onEdit(row.public_id) : null
                                }
                            />
                        ))}
                </TableBody>
            </Table>
            {meta.total > 0 && (
                <div className="px-3 py-1">
                    <ServerPagination
                        meta={meta}
                        url={merchant.products.url()}
                        query={filters.query}
                        only={ONLY}
                        noun={t('table.noun')}
                    />
                </div>
            )}
        </section>
    );
}
