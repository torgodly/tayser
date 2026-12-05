import { Building03Icon, UserAdd01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { EmptyStatePreset } from '@/components/empty-state-preset';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import { useListLoading } from '@/hooks/use-list-loading';
import type { UrlQuery } from '@/hooks/use-url-query';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { driverColumns, type DriverStep } from './driver-columns';
import type { DriverRow, DriversPageProps } from './types';
import { LIST_PROPS } from './use-drivers-url';

/**
 * The MW-4.4 Data Table (4158:67962): search by name or phone, the branch chip (the owner's choice; a branch-bound
 * member's own) with «4 سائقين» at the inline end, the rows (skeletons while it reloads; «لا سائقين بعد» 4158:68453,
 * or no match) and server pagination.
 */
export function DriversTable({
    page,
    query,
    onStep,
}: {
    page: DriversPageProps;
    query: UrlQuery;
    onStep: (step: DriverStep, driver: DriverRow) => void;
}) {
    const { t, i18n } = useTranslation('drivers');
    const loading = useListLoading('drivers');
    const { data: rows, meta } = page.drivers;
    const bound = page.filters.branch === null && page.branch !== null;
    const narrowed =
        page.filters.search !== null || page.filters.status !== null;

    return (
        <section
            aria-label={t('table.label')}
            className="overflow-hidden rounded-2xl border border-shell-card-border bg-shell-card"
        >
            <FilterBar
                url={merchant.delivery.drivers.url()}
                query={query}
                only={LIST_PROPS}
                searchPlaceholder={t('table.search')}
                filters={[
                    {
                        key: 'branch',
                        label: t('filters.branch'),
                        icon: Building03Icon,
                        allLabel: bound
                            ? (page.branch?.name ?? '')
                            : t('filters.all_branches'),
                        readOnly: bound,
                        options: page.branches.map((branch) => ({
                            value: branch.public_id,
                            label: branch.name,
                        })),
                    },
                ]}
                summary={t('table.count', {
                    count: meta.total,
                    formatted: formatNumber(meta.total, i18n.language),
                })}
            />
            <DataTable
                fixed
                data={rows}
                columns={driverColumns(t, onStep)}
                getRowId={(row) => row.public_id}
                getRowLabel={(row) => row.short_name}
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
                            icon={UserAdd01Icon}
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
                        url={merchant.delivery.drivers.url()}
                        query={query}
                        only={LIST_PROPS}
                        noun=""
                    />
                </div>
            )}
        </section>
    );
}
