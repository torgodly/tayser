import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { EmptyStatePreset } from '@/components/empty-state-preset';
import { Button, buttonVariants } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';

import { NotificationDays } from './notification-days';
import type { useNotificationFeed } from './use-notification-feed';

/**
 * «الإشعارات» (MW-1.3 4113:17442, empty 4132:43732): a 480 px modal drawer at the inline end over the overlay, opened
 * by the shell's bell. Focus stays inside and Escape closes it. The feed loads on open (skeleton, error with retry,
 * empty), then the days, each a rounded card of rows; «عرض كل الإشعارات» opens the page.
 */
export function NotificationsDrawer({
    open,
    onOpenChange,
    feed,
    pageUrl,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    feed: ReturnType<typeof useNotificationFeed>;
    pageUrl: string | null;
}) {
    const { t } = useTranslation(['shell', 'notifications']);

    return (
        <DetailSheet
            variant="flow"
            title={t('notifications.title')}
            open={open}
            onOpenChange={onOpenChange}
            actions={
                pageUrl !== null && feed.items.length > 0 ? (
                    <Link
                        href={pageUrl}
                        className={buttonVariants({ variant: 'ghost' })}
                    >
                        {t('notifications:view_all')}
                    </Link>
                ) : undefined
            }
        >
            {feed.loading ? (
                <div className="flex flex-col gap-3">
                    <Skeleton className="h-6 w-16" />
                    <Skeleton className="h-48 w-full rounded-xl" />
                </div>
            ) : feed.failed ? (
                <EmptyStatePreset
                    preset="error"
                    description={t('notifications:error')}
                    action={
                        <Button variant="outline" onClick={feed.load}>
                            {t('notifications:retry')}
                        </Button>
                    }
                />
            ) : feed.items.length === 0 ? (
                <EmptyStatePreset
                    preset="notifications"
                    title={t('notifications.empty_title')}
                    description={t('notifications:empty_description')}
                />
            ) : (
                <NotificationDays items={feed.items} />
            )}
        </DetailSheet>
    );
}
