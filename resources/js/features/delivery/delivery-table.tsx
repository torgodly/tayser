import { PackageIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { EmptyStatePreset } from '@/components/empty-state-preset';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import { useListLoading } from '@/hooks/use-list-loading';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { deliveryColumns } from './delivery-columns';
import type { DeliveryStep } from './delivery-row-actions';
import type { DeliveryPageProps, DeliveryRow } from './types';
import { useDeliveryFilters } from './use-delivery-filters';
import { LIST_PROPS } from './use-delivery-url';

/**
 * The MW-4.0 Data Table (4158:67026): search by order number, customer or driver, the branch, «الاستلام» and period
 * chips (status behind «+») with «4 للتسليم» at the inline end, the rows (skeletons while a filter reloads; «لا طلبات
 * جاهزة للتسليم» 4258:150913, or no match for the search) and server pagination.
 */
export function DeliveryTable({
    page,
    onStep,
}: {
    page: DeliveryPageProps;
    onStep: (step: DeliveryStep, row: DeliveryRow) => void;
}) {
    const { t, i18n } = useTranslation('delivery');
    const loading = useListLoading('orders');
    const filters = useDeliveryFilters(page);
    const { data: rows, meta } = page.orders;
    const narrowed =
        page.filters.search !== null ||
        page.filters.fulfilment !== null ||
        page.filters.from !== null ||
        page.filters.tab !== null;

    return (
        <section
            aria-label={t('table.label')}
            className="overflow-hidden rounded-2xl border border-shell-card-border bg-shell-card"
        >
            <FilterBar
                url={merchant.delivery.url()}
                query={filters.query}
                only={LIST_PROPS}
                searchPlaceholder={t('table.search')}
                filters={filters.chips}
                moreFilters={filters.more}
                period={{
                    label: t('filters.period'),
                    allLabel: t('filters.all'),
                }}
                summary={t('table.count', {
                    count: meta.total,
                    formatted: formatNumber(meta.total, i18n.language),
                })}
            />
            <DataTable
                fixed
                data={rows}
                columns={deliveryColumns(t, onStep)}
                getRowId={(row) => row.public_id}
                getRowLabel={(row) => row.reference}
                caption={t('table.label')}
                loading={loading}
                loadingRows={4}
                empty={
                    narrowed ? (
                        <EmptyStatePreset
                            preset="no_results"
                            size="page"
                            className="max-w-none px-6"
                            title={t('empty.no_results_title')}
                            description={t('empty.no_results_description')}
                        />
                    ) : (
                        <EmptyState
                            size="page"
                            className="max-w-none px-6"
                            icon={PackageIcon}
                            title={t('empty.title')}
                            description={t('empty.description')}
                        />
                    )
                }
            />
            {meta.total > 0 && (
                <div className="px-3 py-1">
                    <ServerPagination
                        meta={meta}
                        url={merchant.delivery.url()}
                        query={filters.query}
                        only={LIST_PROPS}
                        noun=""
                    />
                </div>
            )}
        </section>
    );
}
