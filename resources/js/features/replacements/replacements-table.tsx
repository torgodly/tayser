import { useTranslation } from 'react-i18next';

import { DataTable } from '@/components/data-table';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import { useListLoading } from '@/hooks/use-list-loading';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { replacementColumns } from './replacement-columns';
import type { ReplacementRowAction } from './replacement-row-actions';
import { ReplacementsEmpty } from './replacements-empty';
import type { ReplacementRow, ReplacementsPageProps } from './types';
import { useReplacementFilters } from './use-replacement-filters';
import { LIST_PROPS } from './use-replacements-url';

/**
 * The MW-5.0 Data Table: search by request number or customer name, the branch, «الاستلام» and period chips (the
 * status behind «+») with the result line at the inline end, the rows at fixed widths (skeletons while a filter
 * reloads) and server pagination. With no rows only the centred Empty State shows.
 */
export function ReplacementsTable({
    page,
    onAction,
}: {
    page: ReplacementsPageProps;
    onAction: (action: ReplacementRowAction, request: ReplacementRow) => void;
}) {
    const { t, i18n } = useTranslation('replacements');
    const loading = useListLoading('requests');
    const filters = useReplacementFilters(page);
    const { data: rows, meta } = page.requests;
    const recent =
        page.filters.recent === null ? '' : `_${page.filters.recent}`;

    return (
        <section
            aria-label={t('table.label')}
            className="overflow-hidden rounded-xl border border-shell-card-border bg-shell-card"
        >
            <FilterBar
                url={merchant.exchanges.url()}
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
                    meta.total === 0
                        ? undefined
                        : t(
                              `table.count_${page.filters.status ?? 'all'}${recent}`,
                              {
                                  count: meta.total,
                                  formatted: formatNumber(
                                      meta.total,
                                      i18n.language,
                                  ),
                              },
                          )
                }
            />
            <DataTable
                data={rows}
                columns={replacementColumns(t, onAction)}
                getRowId={(row) => row.public_id}
                getRowLabel={(row) => row.reference}
                fixed
                caption={t('table.label')}
                loading={loading}
                loadingRows={5}
                empty={<ReplacementsEmpty filters={page.filters} />}
            />
            {meta.total > 0 && !loading && (
                <div className="px-3 py-1">
                    <ServerPagination
                        meta={meta}
                        url={merchant.exchanges.url()}
                        query={filters.query}
                        only={LIST_PROPS}
                        noun=""
                    />
                </div>
            )}
        </section>
    );
}
