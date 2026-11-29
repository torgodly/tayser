import { usePage } from '@inertiajs/react';
import type { RowSelectionState } from '@tanstack/react-table';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DataTable } from '@/components/data-table';
import { EmptyStatePreset } from '@/components/empty-state-preset';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import { formatNumber } from '@/lib/format';

import { SalesBulkBar } from './sales-bulk-bar';
import { saleNumber, salesColumns } from './sales-columns';
import { salesFilters } from './sales-filters';
import type { SalesPageProps } from './types';

const ONLY = ['sessions', 'filters', 'counts', 'branch'];

/**
 * Today's in-store sales (MW-1.2 4103:43817) on the kit list pattern: the search row («ابحث برقم الطلب أو الزبون…»)
 * and the filter chips (الفرع for the owner · الاستلام · الفترة, «3 مفتوحة · 8 اليوم» at the end), the bulk bar
 * once rows are selected, the DataTable with its Global DS header, and server pagination («عرض 1–4 من 8»).
 */
export function SalesTable({
    sessions,
    counts,
    branches,
    filters,
    onOpen,
}: Pick<SalesPageProps, 'sessions' | 'counts' | 'branches' | 'filters'> & {
    onOpen: (session: string) => void;
}) {
    const { t, i18n } = useTranslation('sales');
    const url = usePage().url.split('?')[0] ?? '';
    const [selection, setSelection] = useState<RowSelectionState>({});
    const selected = sessions.data.filter(
        (row) => selection[row.public_id] === true,
    );
    const filtered = Object.keys(filters).some((key) => key !== 'page');

    return (
        <section
            aria-label={t('title')}
            className="overflow-hidden rounded-xl border border-shell-card-border bg-shell-card"
        >
            <FilterBar
                url={url}
                query={filters}
                only={ONLY}
                searchPlaceholder={t('table.search')}
                filters={salesFilters(t, branches)}
                period={{
                    label: t('table.period'),
                    allLabel: t('table.today'),
                }}
                summary={t('table.summary', {
                    open: formatNumber(counts.open, i18n.language),
                    today: formatNumber(counts.today, i18n.language),
                })}
            />
            {selected.length > 0 && (
                <SalesBulkBar
                    selected={selected}
                    onClear={() => setSelection({})}
                />
            )}
            <DataTable
                data={sessions.data}
                columns={salesColumns(t, i18n.language, onOpen)}
                getRowId={(row) => row.public_id}
                getRowLabel={saleNumber}
                selectable
                caption={t('title')}
                rowSelection={selection}
                onRowSelectionChange={setSelection}
                empty={
                    <EmptyStatePreset
                        preset={filtered ? 'no_results' : 'list'}
                        title={t(
                            filtered
                                ? 'table.no_results_title'
                                : 'table.empty_title',
                        )}
                        description={t(
                            filtered
                                ? 'table.no_results_description'
                                : 'table.empty_description',
                        )}
                    />
                }
            />
            {sessions.meta.total > 0 && (
                <ServerPagination
                    meta={sessions.meta}
                    url={url}
                    query={filters}
                    only={ONLY}
                    noun={t('table.noun')}
                />
            )}
        </section>
    );
}
