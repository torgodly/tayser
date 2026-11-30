import { router } from '@inertiajs/react';
import { WifiOff01Icon } from '@hugeicons/core-free-icons';
import { useEffect, useState } from 'react';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { Button } from '@/components/ui/button';

type OfflineRetryDialogProps = {
    title: string;
    heading: string;
    description: string;
    retry: string;
};

/**
 * A list page's own «بدون اتصال» window (MW-2.0 4234:128064, MW-3.0 4234:128343): when the browser goes offline or a
 * visit cannot reach the server, it says what the page still shows and what waits for the connection; the retry
 * reloads. The copy is the page's. As drawn the outcome sits lower in the window (485 high: 100 above the icon).
 */
export function OfflineRetryDialog({
    title,
    heading,
    description,
    retry,
}: OfflineRetryDialogProps) {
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
            title={title}
            open={offline}
            onOpenChange={setOffline}
            focusStep
            actions={
                <Button
                    size="xl"
                    onClick={() => {
                        setOffline(false);
                        router.reload();
                    }}
                >
                    {retry}
                </Button>
            }
        >
            <ResultPanel
                icon={WifiOff01Icon}
                tone="warning"
                title={heading}
                description={description}
                live
                className="pt-25"
            />
        </ResultDialog>
    );
}
