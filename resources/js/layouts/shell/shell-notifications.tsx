import { Notification03Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { EmptyStatePreset } from '@/components/empty-state-preset';
import { NotificationsPopover } from '@/components/notifications-popover';
import { Button, buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { Skeleton } from '@/components/ui/skeleton';
import { useNotificationFeed } from '@/features/notifications/use-notification-feed';
import { formatCount } from '@/lib/format';

import { useShell } from './shell-context';

type ShellNotificationsProps = {
    className: string;
    dotClassName: string;
    side?: 'bottom' | 'inline-end';
};

function FeedLoading() {
    return (
        <div className="flex flex-col gap-2">
            {[0, 1, 2].map((row) => (
                <Skeleton key={row} className="h-20 w-full rounded-[14px]" />
            ))}
        </div>
    );
}

/**
 * The bell (rail «الإشعارات» or top bar) with a Danger dot while anything is unread, opening the notifications panel.
 * The count comes from the deferred `shell_counts`; the day-grouped feed (MW-1.3) loads each time the panel opens.
 */
export function ShellNotifications({
    className,
    dotClassName,
    side = 'inline-end',
}: ShellNotificationsProps) {
    const { t, i18n } = useTranslation(['shell', 'notifications']);
    const { counts, shell } = useShell();
    const links = shell.notifications;
    const feed = useNotificationFeed(links?.feed_url ?? null);
    const unread = feed.unread ?? counts?.notifications ?? 0;
    const label =
        unread > 0
            ? t('notifications.label_count', { count: unread })
            : t('notifications.label');

    return (
        <NotificationsPopover
            side={side}
            title={t('notifications.title')}
            summary={
                unread > 0
                    ? t('notifications.unread', {
                          count: unread,
                          formattedCount: formatCount(unread, i18n.language),
                      })
                    : undefined
            }
            days={feed.days}
            empty={{
                title: t('notifications.empty_title'),
                description: t('notifications:empty_description'),
            }}
            onOpenChange={(open) => open && feed.load()}
            status={
                feed.loading ? (
                    <FeedLoading />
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
                ) : undefined
            }
            footer={
                links !== null && (
                    <Link
                        href={links.page_url}
                        className={buttonVariants({ variant: 'ghost' })}
                    >
                        {t('notifications:view_all')}
                    </Link>
                )
            }
            trigger={
                <button
                    type="button"
                    aria-label={label}
                    className={className}
                    data-roving-item=""
                >
                    <Icon icon={Notification03Icon} size="md" />
                    {unread > 0 && (
                        <span aria-hidden="true" className={dotClassName} />
                    )}
                </button>
            }
        />
    );
}
