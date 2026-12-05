import { Calendar03Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { EmptyStatePreset } from '@/components/empty-state-preset';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import { useListLoading } from '@/hooks/use-list-loading';
import merchant from '@/routes/merchant';

import {
    installmentColumns,
    type InstallmentStep,
} from './installment-columns';
import { installmentCount } from './installment-text';
import type {
    InstallmentRow,
    InstallmentsPageProps,
    InstallmentsPayload,
} from './types';
import { useInstallmentsFilters } from './use-installments-filters';
import { LIST_PROPS } from './use-installments-url';

/**
 * The MW-6.0 Data Table (4176:79979): search by order number or customer, the branch, «الاستلام» and month chips
 * with «124 قسطاً» at the inline end, the rows (skeletons while a filter reloads; «لا أقساط بعد» 4176:80920, or no
 * match) and server pagination.
 */
export function InstallmentTable({
    page,
    payload,
    onStep,
}: {
    page: InstallmentsPageProps;
    payload: InstallmentsPayload;
    onStep: (step: InstallmentStep, row: InstallmentRow) => void;
}) {
    const { t, i18n } = useTranslation('installments');
    const loading = useListLoading('installments');
    const filters = useInstallmentsFilters(page);
    const { data: rows, meta } = payload;
    const narrowed =
        page.filters.search !== null ||
        page.filters.fulfilment !== null ||
        page.filters.tab !== null;

    return (
        <section
            aria-label={t('table.label')}
            className="overflow-hidden rounded-2xl border border-shell-card-border bg-shell-card"
        >
            <FilterBar
                url={merchant.installments.url()}
                query={filters.query}
                only={LIST_PROPS}
                searchPlaceholder={t('table.search')}
                filters={filters.chips}
                summary={installmentCount(t, meta.total, i18n.language)}
            />
            <DataTable
                data={rows}
                columns={installmentColumns(t, onStep)}
                getRowId={(row) => row.public_id}
                getRowLabel={(row) => row.order_reference}
                caption={t('table.label')}
                loading={loading}
                loadingRows={4}
                fixed
                empty={
                    narrowed ? (
                        <EmptyStatePreset
                            preset="no_results"
                            title={t('empty.no_results_title')}
                            description={t('empty.no_results_description')}
                        />
                    ) : (
                        <EmptyState
                            icon={Calendar03Icon}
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
                        url={merchant.installments.url()}
                        query={filters.query}
                        only={LIST_PROPS}
                        noun={t('table.noun')}
                    />
                </div>
            )}
        </section>
    );
}
