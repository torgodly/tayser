import {
    Building03Icon,
    DeliveryTruck01Icon,
    Menu01Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import type { FilterDefinition } from '@/components/filter-chip';
import type { UrlQuery } from '@/hooks/use-url-query';
import { shortBranch } from '@/lib/short-branch';

import type { DeliveryPageProps, DeliveryTab } from './types';

const TABS: DeliveryTab[] = [
    'awaiting_driver',
    'awaiting_cash',
    'with_driver',
    'in_branch',
    'assigned',
    'failed',
];

/** The tabs a KPI card already shows; the «+» status chip is the way to «معيّن» and «تعذّر التوصيل». */
const KPI_TABS: string[] = [
    'awaiting_driver',
    'awaiting_cash',
    'with_driver',
    'in_branch',
];

/**
 * The board's URL query and filter chips (4158:67531–34, in reading order): «الفرع» (the owner's choice; a branch-bound
 * member's own branch, «قرجي» as drawn), «الاستلام» (pickup or delivery) and the period (the FilterBar's own); behind
 * «+» the status. As in MW-3.0, these chips carry ✕ even at «الكل» (it takes them off the bar; «+» brings them back).
 */
export function useDeliveryFilters(page: DeliveryPageProps): {
    query: UrlQuery;
    chips: FilterDefinition[];
    more: FilterDefinition[];
} {
    const { t } = useTranslation('delivery');
    const { filters, orders } = page;
    const query: UrlQuery = {
        tab: filters.tab ?? undefined,
        search: filters.search ?? undefined,
        branch: filters.branch ?? undefined,
        fulfilment: filters.fulfilment ?? undefined,
        from: filters.from ?? undefined,
        to: filters.to ?? undefined,
        page:
            orders.meta.current_page > 1
                ? String(orders.meta.current_page)
                : undefined,
    };
    const bound = filters.branch === null && page.branch !== null;
    const branches = bound
        ? page.branches.filter((branch) => branch.name === page.branch?.name)
        : page.branches;

    return {
        query,
        chips: [
            {
                key: 'branch',
                label: t('filters.branch'),
                icon: Building03Icon,
                removable: true,
                allLabel: bound
                    ? shortBranch(page.branch?.name ?? '')
                    : t('filters.all_branches'),
                options: branches.map((branch) => ({
                    value: branch.public_id,
                    label: shortBranch(branch.name),
                })),
            },
            {
                key: 'fulfilment',
                label: t('filters.fulfilment'),
                icon: DeliveryTruck01Icon,
                removable: true,
                allLabel: t('filters.all'),
                options: (['pickup', 'delivery'] as const).map((value) => ({
                    value,
                    label: t(`filters.${value}`),
                })),
            },
        ],
        more: [
            {
                key: 'tab',
                label: t('filters.state'),
                icon: Menu01Icon,
                allLabel: t('filters.all'),
                idleValues: KPI_TABS,
                options: TABS.map((tab) => ({
                    value: tab,
                    label: t(`state.${tab}`),
                })),
            },
        ],
    };
}
