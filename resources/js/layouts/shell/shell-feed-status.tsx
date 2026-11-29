import { useTranslation } from 'react-i18next';

import { EmptyStatePreset } from '@/components/empty-state-preset';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import type { useNotificationFeed } from '@/features/notifications/use-notification-feed';

/** The bell popover's body while the feed loads (three card skeletons) or after it failed (error with retry). */
export function FeedStatus({
    feed,
}: {
    feed: ReturnType<typeof useNotificationFeed>;
}) {
    const { t } = useTranslation('notifications');

    if (feed.loading) {
        return (
            <div className="flex flex-col gap-2">
                {[0, 1, 2].map((row) => (
                    <Skeleton
                        key={row}
                        className="h-20 w-full rounded-[14px]"
                    />
                ))}
            </div>
        );
    }

    return feed.failed ? (
        <EmptyStatePreset
            preset="error"
            description={t('error')}
            action={
                <Button variant="outline" onClick={feed.load}>
                    {t('retry')}
                </Button>
            }
        />
    ) : null;
}
