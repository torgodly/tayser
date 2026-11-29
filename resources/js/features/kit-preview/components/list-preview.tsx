import {
    Building03Icon,
    DeliveryTruck01Icon,
} from '@hugeicons/core-free-icons';
import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DataTable } from '@/components/data-table';
import { EmptyStatePreset } from '@/components/empty-state-preset';
import { FilterBar } from '@/components/filter-bar';
import { ServerPagination } from '@/components/server-pagination';
import {
    SegmentedControl,
    SegmentedControlItem,
} from '@/components/ui/segmented-control';
import { listColumns } from '@/features/kit-preview/components/list-columns';
import { PreviewSection } from '@/features/kit-preview/components/preview-section';
import { sampleRows } from '@/features/kit-preview/lib/sample-composites';

const views = ['rows', 'loading', 'empty'] as const;

/** FilterBar (2110:646) over a DataTable with presets, loading and empty bodies, and server pagination (URL-synced). */
export function ListPreview() {
    const { t } = useTranslation('kit');
    const page = usePage();
    const [path, search = ''] = page.url.split('?');
    const query = Object.fromEntries(new URLSearchParams(search));
    const [view, setView] = useState<(typeof views)[number]>('rows');
    const options = (keys: string[]) =>
        keys.map((key) => ({ value: key, label: t(`sample.filter_${key}`) }));

    return (
        <PreviewSection
            id="list"
            title={t('sections.list')}
            figmaNode="4277:124522"
        >
            <SegmentedControl
                className="w-80"
                aria-label={t('sections.list')}
                value={[view]}
                onValueChange={(value) =>
                    setView(
                        (value[0] as (typeof views)[number] | undefined) ??
                            'rows',
                    )
                }
            >
                {views.map((item) => (
                    <SegmentedControlItem key={item} value={item}>
                        {t(`states.${item}`)}
                    </SegmentedControlItem>
                ))}
            </SegmentedControl>
            <div
                data-kit-sample="list"
                className="overflow-hidden rounded-xl border border-border"
            >
                <FilterBar
                    url={path ?? '/dev/kit'}
                    query={query}
                    only={['__kit']}
                    searchPlaceholder={t('sample.search_orders')}
                    filters={[
                        {
                            key: 'branch',
                            label: t('sample.filter_branch'),
                            icon: Building03Icon,
                            allLabel: t('sample.all'),
                            options: options(['gurji', 'dahra']),
                        },
                    ]}
                    moreFilters={[
                        {
                            key: 'method',
                            label: t('sample.filter_method'),
                            icon: DeliveryTruck01Icon,
                            allLabel: t('sample.all'),
                            options: options(['pickup', 'delivery']),
                        },
                    ]}
                    period={{
                        label: t('sample.filter_period'),
                        allLabel: t('sample.all'),
                    }}
                    onExport={() => undefined}
                    summary={t('sample.list_summary')}
                />
                <DataTable
                    data={view === 'rows' ? sampleRows : []}
                    columns={listColumns}
                    getRowId={(row) => row.id}
                    selectable
                    caption={t('sections.list')}
                    loading={view === 'loading'}
                    empty={<EmptyStatePreset preset="filtered" />}
                />
                <ServerPagination
                    meta={{
                        current_page: Number(query.page ?? 1),
                        last_page: 12,
                        per_page: 10,
                        total: 118,
                    }}
                    url={path ?? '/dev/kit'}
                    query={query}
                    only={['__kit']}
                    noun={t('sample.orders_noun')}
                />
            </div>
        </PreviewSection>
    );
}
