import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { useFlashToast } from '@/hooks/use-flash-toast';

import type { ProductsPageProps } from './types';

const TOASTS = [
    'product_saved',
    'product_updated',
    'product_published',
    'product_archived',
    'products_archived',
    'prices_changed',
    'quick_saved',
    'options_saved',
    'bundle_saved',
    'bundle_stopped',
] as const;

/**
 * The notices above the KPI tabs: «عرض فقط» for staff who only read products (MW-2.0 «البائع» 4134:52390), the store
 * still being activated (4134:51754), and «تم تعديل السعر» after a price change (4103:43242: live for customers at
 * once, orders already sent keep their price). Other saves confirm with a toast.
 */
export function ProductsNotices({
    store,
    canManage,
}: {
    store: ProductsPageProps['store']['status'];
    canManage: boolean;
}) {
    const { t } = useTranslation('products');
    const status = usePage().props.flash.status;

    useFlashToast(
        Object.fromEntries(TOASTS.map((key) => [key, t(`toasts.${key}`)])),
    );

    return (
        <>
            {(!canManage || store === 'pending_activation') && (
                <div className="flex flex-wrap justify-end gap-2">
                    {!canManage && (
                        <Badge tone="info">{t('notices.read_only')}</Badge>
                    )}
                    {store === 'pending_activation' && (
                        <Badge tone="info">
                            {t('notices.pending_activation')}
                        </Badge>
                    )}
                </div>
            )}
            {status === 'price_updated' && (
                <Alert tone="info">
                    <AlertTitle>{t('notices.price_updated_title')}</AlertTitle>
                    <AlertDescription>
                        {t('notices.price_updated_description')}
                    </AlertDescription>
                </Alert>
            )}
        </>
    );
}
