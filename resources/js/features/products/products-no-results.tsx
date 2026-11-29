import { useTranslation } from 'react-i18next';

import { EmptyStatePreset } from '@/components/empty-state-preset';

/**
 * «لا نتائج» (MW-2.0 4134:51115): a search that finds nothing names the term and suggests a shorter name, the SKU or
 * removing the branch filter; a tab or filter with nothing in it says so.
 */
export function ProductsNoResults({ search }: { search: string | null }) {
    const { t } = useTranslation('products');
    const term = search?.trim() ?? '';

    return term === '' ? (
        <EmptyStatePreset
            preset="filtered"
            title={t('table.empty_filtered_title')}
            description={t('table.empty_filtered_description')}
        />
    ) : (
        <EmptyStatePreset
            preset="no_results"
            title={t('table.no_results_title', { search: term })}
            description={t('table.no_results_description')}
        />
    );
}
