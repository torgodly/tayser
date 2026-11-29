import { router } from '@inertiajs/react';
import { WifiOff01Icon } from '@hugeicons/core-free-icons';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { Button } from '@/components/ui/button';

/**
 * «بدون اتصال» (MW-2.0 4234:128064): when the browser goes offline or a visit cannot reach the server, a window says
 * the page shows the last copy of the products and that publishing needs a connection; «إعادة المحاولة» reloads.
 */
export function OfflineDialog() {
    const { t } = useTranslation('products');
    const [offline, setOffline] = useState(false);

    useEffect(() => {
        const goOffline = () => setOffline(true);
        const goOnline = () => setOffline(false);
        const offNetwork = router.on('networkError', goOffline);

        window.addEventListener('offline', goOffline);
        window.addEventListener('online', goOnline);

        return () => {
            offNetwork();
            window.removeEventListener('offline', goOffline);
            window.removeEventListener('online', goOnline);
        };
    }, []);

    return (
        <ResultDialog
            title={t('offline.title')}
            open={offline}
            onOpenChange={setOffline}
            actions={
                <Button
                    size="xl"
                    onClick={() => {
                        setOffline(false);
                        router.reload();
                    }}
                >
                    {t('offline.retry')}
                </Button>
            }
        >
            <ResultPanel
                icon={WifiOff01Icon}
                tone="warning"
                title={t('offline.heading')}
                description={t('offline.description')}
                live
            />
        </ResultDialog>
    );
}
