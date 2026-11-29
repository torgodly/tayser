import { Notification03Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { NotificationsPopover } from '@/components/notifications-popover';
import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { NotificationsDrawer } from '@/features/notifications/notifications-drawer';
import { useNotificationFeed } from '@/features/notifications/use-notification-feed';
import { formatCount } from '@/lib/format';

import { useShell } from './shell-context';
import { FeedStatus } from './shell-feed-status';

type ShellNotificationsProps = {
    className: string;
    dotClassName: string;
    side?: 'bottom' | 'inline-end';
};

/**
 * The bell (rail «الإشعارات» or top bar) with a Danger dot while anything is unread: the merchant portal's opens the
 * MW-1.3 drawer, the other portals' a popover.
 * The count comes from the deferred `shell_counts`; the day-grouped feed (MW-1.3) loads each time the panel opens.
 */
export function ShellNotifications({
    className,
    dotClassName,
    side = 'inline-end',
}: ShellNotificationsProps) {
    const { t, i18n } = useTranslation(['shell', 'notifications']);
    const { counts, shell, portal } = useShell();
    const links = shell.notifications;
    const feed = useNotificationFeed(links?.feed_url ?? null);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const unread = feed.unread ?? counts?.notifications ?? 0;
    const label =
        unread > 0
            ? t('notifications.label_count', { count: unread })
            : t('notifications.label');

    const bell = (
        <button
            type="button"
            aria-label={label}
            className={className}
            data-roving-item=""
            aria-haspopup={portal === 'merchant' ? 'dialog' : undefined}
            onClick={
                portal === 'merchant'
                    ? () => {
                          setDrawerOpen(true);
                          feed.load();
                      }
                    : undefined
            }
        >
            <Icon icon={Notification03Icon} size="md" />
            {unread > 0 && <span aria-hidden="true" className={dotClassName} />}
        </button>
    );

    if (portal === 'merchant') {
        // MW-1.3 (4113:17442): the merchant bell opens the notifications as a modal drawer.
        return (
            <>
                {bell}
                <NotificationsDrawer
                    open={drawerOpen}
                    onOpenChange={setDrawerOpen}
                    feed={feed}
                    pageUrl={links?.page_url ?? null}
                />
            </>
        );
    }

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
                feed.loading || feed.failed ? (
                    <FeedStatus feed={feed} />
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
            trigger={bell}
        />
    );
}
