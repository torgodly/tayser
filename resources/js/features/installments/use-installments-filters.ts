import {
    Building03Icon,
    Calendar03Icon,
    DeliveryTruck01Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import type { FilterDefinition } from '@/components/filter-chip';
import type { UrlQuery } from '@/hooks/use-url-query';

import { monthName } from './installment-text';
import type { InstallmentsPageProps } from './types';

/**
 * The list's URL query and filter chips (4176:79983, in reading order): «الفرع» (the owner's choice; a branch-bound
 * member's own branch), «الاستلام» and «الفترة», the collection month (the months that have installments).
 */
export function useInstallmentsFilters(page: InstallmentsPageProps): {
    query: UrlQuery;
    /** The query «تصدير» sends: the view as filtered now, without the page. */
    exportQuery: Record<string, string>;
    chips: FilterDefinition[];
} {
    const { t, i18n } = useTranslation('installments');
    const { filters } = page;
    const current = page.installments?.meta.current_page ?? 1;
    const query: UrlQuery = {
        month: filters.month,
        tab: filters.tab ?? undefined,
        search: filters.search ?? undefined,
        branch: filters.branch ?? undefined,
        fulfilment: filters.fulfilment ?? undefined,
        page: current > 1 ? String(current) : undefined,
    };
    const bound = filters.branch === null && page.branch !== null;
    const branches = bound
        ? page.branches.filter((branch) => branch.name === page.branch?.name)
        : page.branches;

    return {
        query,
        exportQuery: Object.fromEntries(
            Object.entries(query).filter(
                (entry): entry is [string, string] =>
                    entry[1] !== undefined && entry[0] !== 'page',
            ),
        ),
        chips: [
            {
                key: 'branch',
                label: t('filters.branch'),
                icon: Building03Icon,
                allLabel: bound
                    ? (page.branch?.name ?? '')
                    : t('filters.all_branches'),
                readOnly: bound,
                options: branches.map((branch) => ({
                    value: branch.public_id,
                    label: branch.name,
                })),
            },
            {
                key: 'fulfilment',
                label: t('filters.fulfilment'),
                icon: DeliveryTruck01Icon,
                allLabel: t('filters.all'),
                options: (['pickup', 'delivery'] as const).map((value) => ({
                    value,
                    label: t(`filters.${value}`),
                })),
            },
            {
                key: 'month',
                label: t('filters.period'),
                icon: Calendar03Icon,
                allLabel: monthName(page.month.value, i18n.language),
                options: page.months.map((month) => ({
                    value: month,
                    label: monthName(month, i18n.language),
                })),
            },
        ],
    };
}
