import {
    Building03Icon,
    DeliveryTruck01Icon,
    Menu01Icon,
} from '@hugeicons/core-free-icons';
import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import type { FilterDefinition } from '@/components/filter-chip';
import type { UrlQuery } from '@/hooks/use-url-query';

import type { ReplacementsPageProps, ReplacementTab } from './types';

const TABS: ReplacementTab[] = ['new', 'inspecting', 'replaced', 'rejected'];

/** «قرجي» for «فرع قرجي»: the chip's value, as Figma writes it. */
export const shortBranch = (name: string): string =>
    name.replace(/^فرع\s+/u, '');

/**
 * The replacements list's URL query and filter chips (MW-5.0, in reading order): «الفرع» (the owner's choice; the
 * branch of branch-bound staff) and «الاستلام» (from the branch or delivery); behind «+» the status. The period chip
 * is the FilterBar's own.
 */
export function useReplacementFilters(page: ReplacementsPageProps): {
    query: UrlQuery;
    chips: FilterDefinition[];
    more: FilterDefinition[];
} {
    const { t } = useTranslation('replacements');
    const { filters, requests } = page;
    const explicitTab = new URL(
        usePage().url,
        'http://localhost',
    ).searchParams.has('status');
    const query: UrlQuery = {
        status: explicitTab ? (filters.status ?? 'all') : undefined,
        search: filters.search ?? undefined,
        branch: filters.branch ?? undefined,
        from: filters.from ?? undefined,
        to: filters.to ?? undefined,
        fulfilment: filters.fulfilment ?? undefined,
        page:
            requests.meta.current_page > 1
                ? String(requests.meta.current_page)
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
                key: 'status',
                label: t('filters.status'),
                icon: Menu01Icon,
                allLabel: t('filters.all'),
                idleValues: ['all', ...TABS],
                options: TABS.map((tab) => ({
                    value: tab,
                    label: t(`filters.tabs.${tab}`),
                })),
            },
        ],
    };
}
