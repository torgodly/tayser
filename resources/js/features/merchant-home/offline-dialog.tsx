import { PackageIcon, HourglassIcon } from '@hugeicons/core-free-icons';
import { Link, usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { useOnlineStatus } from '@/hooks/use-online-status';
import merchant from '@/routes/merchant';

import { OfflineOrderList } from './offline-order-list';
import type { HomeOrderRow } from './types';

/**
 * «بدون اتصال» (MW-1.0 4113:18031): when the connection drops (the browser goes offline, or a visit fails on the
 * network) a window says that selling and handing over wait for the connection, and lists what the page last loaded:
 * today's orders ready to hand over and those waiting for a reply. It closes itself once the connection returns.
 */
export function OfflineDialog() {
    const { t } = useTranslation('home');
    const { online, dismiss } = useOnlineStatus();
    const { today_orders: orders } = usePage<{
        today_orders?: { rows: HomeOrderRow[] } | null;
    }>().props;
    const rows = orders?.rows ?? [];
    const ready = rows.filter((row) => row.status === 'ready');
    const waiting = rows.filter((row) => row.status === 'new');

    return (
        <ResultDialog
            title={t('offline.title')}
            open={!online}
            onOpenChange={(open) => !open && dismiss()}
        >
            <Alert tone="danger">
                <AlertTitle>{t('offline.alert_title')}</AlertTitle>
                <AlertDescription>
                    {t('offline.alert_description')}
                </AlertDescription>
            </Alert>
            {ready.length > 0 && (
                <OfflineOrderList
                    title={t('offline.ready')}
                    icon={PackageIcon}
                    rows={ready}
                    action={
                        <Link
                            href={merchant.orders.url({
                                query: { status: 'ready' },
                            })}
                            className="rounded-xs text-xs font-bold text-brand-subtle-foreground outline-none hover:underline focus-visible:shadow-focus"
                        >
                            {t('offline.all')}
                        </Link>
                    }
                />
            )}
            {waiting.length > 0 && (
                <OfflineOrderList
                    title={t('offline.waiting')}
                    icon={HourglassIcon}
                    rows={waiting}
                />
            )}
        </ResultDialog>
    );
}
