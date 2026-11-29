import { useTranslation } from 'react-i18next';

import { OfflineRetryDialog } from '@/components/offline-retry-dialog';

/**
 * «بدون اتصال» (MW-2.0 4234:128064): the page shows the last copy of the products and publishing needs a connection;
 * «إعادة المحاولة» reloads.
 */
export function OfflineDialog() {
    const { t } = useTranslation('products');

    return (
        <OfflineRetryDialog
            title={t('offline.title')}
            heading={t('offline.heading')}
            description={t('offline.description')}
            retry={t('offline.retry')}
        />
    );
}
