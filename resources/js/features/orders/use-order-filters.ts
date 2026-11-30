import {
    Building03Icon,
    DeliveryTruck01Icon,
    Menu01Icon,
    SmartPhone01Icon,
    Wallet01Icon,
} from '@hugeicons/core-free-icons';
import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import type { FilterDefinition } from '@/components/filter-chip';
import type { UrlQuery } from '@/hooks/use-url-query';

import type { OrdersPageProps, OrderTab } from './types';

const TABS: OrderTab[] = [
    'needs_action',
    'new',
    'preparing',
    'ready',
    'delivered',
    'closed',
];

const KPI_TABS: string[] = ['all', 'new', 'preparing', 'ready', 'delivered'];

/** «قرجي» for «فرع قرجي»: the chip's value and the windows' «الفرع» row, as Figma writes them. */
export const shortBranch = (name: string): string =>
    name.replace(/^فرع\s+/u, '');

/**
 * The orders list's URL query and filter chips (4147:60949, in reading order): «الفرع» (the owner's choice; the
 * branch of branch-bound staff), «الاستلام» (from the branch or delivery), and behind «+» the way of paying, the source and
 * the status (the way to «ملغاة», which has no KPI card). The period chip is the FilterBar's own. As drawn
 * (4147:60952) the branch reads «قرجي» and the first chips carry ✕ even at «الكل» (it takes them off the bar).
 */
export function useOrderFilters(page: OrdersPageProps): {
    query: UrlQuery;
    chips: FilterDefinition[];
    more: FilterDefinition[];
} {
    const { t } = useTranslation('orders');
    const { filters, orders } = page;
    const explicitTab = new URL(
        usePage().url,
        'http://localhost',
    ).searchParams.has('status');
    const query: UrlQuery = {
        // Without a tab in the URL the page opens on «جديدة», and a search looks through every order (4147:65240).
        status: explicitTab ? (filters.status ?? 'all') : undefined,
        search: filters.search ?? undefined,
        branch: filters.branch ?? undefined,
        from: filters.from ?? undefined,
        to: filters.to ?? undefined,
        payment: filters.payment ?? undefined,
        source: filters.source ?? undefined,
        fulfilment: filters.fulfilment ?? undefined,
        page:
            orders.meta.current_page > 1
                ? String(orders.meta.current_page)
                : undefined,
    };
    const choice = (
        key: string,
        label: string,
        icon: FilterDefinition['icon'],
        values: string[],
        removable = false,
    ): FilterDefinition => ({
        key,
        label: t(`filters.${label}`),
        icon,
        removable,
        allLabel: t('filters.all'),
        options: values.map((value) => ({
            value,
            label: t(`filters.${value}`),
        })),
    });
    const status: FilterDefinition = {
        key: 'status',
        label: t('filters.status'),
        icon: Menu01Icon,
        allLabel: t('filters.all'),
        // A KPI card already shows its tab; the chip is for the statuses without a card («ملغاة», «تحتاج إجراء»).
        idleValues: KPI_TABS,
        options: TABS.map((tab) => ({
            value: tab,
            label: t(`filters.tabs.${tab}`),
        })),
    };
    const chips: FilterDefinition[] = [];

    // Branch-bound staff see their branch as the chip's value (4147:60955 «الفرع قرجي»); the owner picks one or all.
    const bound = filters.branch === null && page.branch !== null;
    const branchOptions = bound
        ? page.branches.filter((branch) => branch.name === page.branch?.name)
        : page.branches;
    chips.push({
        key: 'branch',
        label: t('filters.branch'),
        icon: Building03Icon,
        removable: true,
        allLabel: bound
            ? shortBranch(page.branch?.name ?? '')
            : t('filters.all_branches'),
        options: branchOptions.map((branch) => ({
            value: branch.public_id,
            label: shortBranch(branch.name),
        })),
    });

    chips.push(
        choice(
            'fulfilment',
            'fulfilment',
            DeliveryTruck01Icon,
            ['pickup', 'delivery'],
            true,
        ),
    );

    return {
        query,
        chips,
        more: [
            choice('payment', 'payment', Wallet01Icon, ['installment', 'cash']),
            choice('source', 'source', SmartPhone01Icon, ['app', 'in_store']),
            status,
        ],
    };
}
