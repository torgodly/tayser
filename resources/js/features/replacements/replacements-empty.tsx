import { PackageIcon, Search01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';

import type { ReplacementFilters } from './types';

/**
 * The list with no rows (MW-5.0 «فارغ»): «لا طلبات استبدال» with the package icon, another tab's «لا طلبات هنا الآن»,
 * or a search's «لا يوجد طلب بهذا الرقم».
 */
export function ReplacementsEmpty({
    filters,
}: {
    filters: ReplacementFilters;
}) {
    const { t } = useTranslation('replacements');
    const searching = filters.search !== null;
    const prefix = searching
        ? 'no_results_'
        : [null, 'new'].includes(filters.status)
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
