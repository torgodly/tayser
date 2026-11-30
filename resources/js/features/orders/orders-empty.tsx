import { PackageIcon, Search01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';

import type { OrderFilters } from './types';

/**
 * The orders list with no rows (Empty State · Page, centred across the table): «لا طلبات جديدة الآن» with the package
 * icon (4147:63259), another tab's «لا طلبات هنا الآن», or a search's «لا يوجد طلب بهذا الرقم» (4147:65240); the
 * description stays on one line as drawn.
 */
export function OrdersEmpty({ filters }: { filters: OrderFilters }) {
    const { t } = useTranslation('orders');
    const searching = filters.search !== null;
    const prefix = searching
        ? 'no_results_'
        : [null, 'new', 'needs_action'].includes(filters.status)
          ? ''
          : 'tab_';

    return (
        <EmptyState
            kind={searching ? 'no_results' : 'empty'}
            icon={searching ? Search01Icon : PackageIcon}
            size="page"
            className="max-w-none px-6"
            title={t(`empty.${prefix}title`)}
            description={t(`empty.${prefix}description`)}
        />
    );
}
