import {
    Building03Icon,
    Layers01Icon,
    Menu01Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import type { FilterDefinition } from '@/components/filter-chip';
import type { UrlQuery } from '@/hooks/use-url-query';

import type { ProductsPageProps, ProductTab } from './types';

const STATUS_TABS: ProductTab[] = [
    'drafts',
    'published',
    'archived',
    'cash_only',
    'running_low',
];

/**
 * The list's URL query and filter chips: category, the branch whose stock the owner looks at (branch-bound staff see
 * their own branch as a fixed chip, as Figma draws it for the manager and the seller), and the status behind «+» (the
 * way to «مؤرشف», which has no KPI card).
 */
export function useProductFilters(page: ProductsPageProps): {
    query: UrlQuery;
    chips: FilterDefinition[];
    more: FilterDefinition[];
} {
    const { t } = useTranslation('products');
    const { filters, products } = page;
    const query: UrlQuery = {
        tab: filters.tab === 'all' ? undefined : filters.tab,
        search: filters.search ?? undefined,
        category: filters.category ?? undefined,
        branch: filters.branch ?? undefined,
        sort: filters.sort ?? undefined,
        page:
            products.meta.current_page > 1
                ? String(products.meta.current_page)
                : undefined,
    };
    const chips: FilterDefinition[] = [
        {
            key: 'category',
            label: t('filters.category'),
            icon: Layers01Icon,
            allLabel: t('filters.all'),
            options: page.categories.map((category) => ({
                value: category.public_id,
                label: category.name,
            })),
        },
    ];

    const own = page.branches.length === 1 ? page.branches[0] : undefined;

    if (own !== undefined) {
        chips.push({
            key: 'branch',
            label: t('filters.branch'),
            icon: Building03Icon,
            allLabel: own.name,
            options: [],
            readOnly: true,
        });
    } else if (page.branches.length > 1) {
        chips.push({
            key: 'branch',
            label: t('filters.branch'),
            icon: Building03Icon,
            allLabel: t('filters.all_branches'),
            options: page.branches.map((branch) => ({
                value: branch.public_id,
                label: branch.name,
            })),
        });
    }

    return {
        query,
        chips,
        more: [
            {
                key: 'tab',
                label: t('filters.status'),
                icon: Menu01Icon,
                allLabel: t('filters.all'),
                options: STATUS_TABS.map((tab) => ({
                    value: tab,
                    label: t(`kpis.${tab}`),
                })),
            },
        ],
    };
}
