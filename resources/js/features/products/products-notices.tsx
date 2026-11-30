import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { useFlashToast } from '@/hooks/use-flash-toast';

import type { ProductsPageProps } from './types';

const TOASTS = [
    'product_saved',
    'product_updated',
    'product_published',
    'product_archived',
    'product_restored',
    'products_archived',
    'products_hidden',
    'products_shown',
    'drafts_published',
    'prices_changed',
    'quick_saved',
    'options_saved',
    'variant_deleted',
    'variant_archived',
    'bundle_saved',
    'bundle_stopped',
] as const;

/**
 * The notices above the KPI tabs: «عرض فقط» at the inline start for staff who only read products (MW-2.0 «البائع»
 * 4134:52390) and the store still being activated (4134:51754). Saves confirm with a toast; price changes with the
 * list's own alert (PriceNoticeAlert).
 */
export function ProductsNotices({
    store,
    canManage,
}: {
    store: ProductsPageProps['store']['status'];
    canManage: boolean;
}) {
    const { t } = useTranslation('products');

    useFlashToast(
        Object.fromEntries(TOASTS.map((key) => [key, t(`toasts.${key}`)])),
    );

    if (canManage && store !== 'pending_activation') {
        return null;
    }

    return (
        <div className="flex flex-wrap justify-start gap-2">
            {!canManage && <Badge tone="info">{t('notices.read_only')}</Badge>}
            {store === 'pending_activation' && (
                <Badge tone="info">{t('notices.pending_activation')}</Badge>
            )}
        </div>
    );
}
