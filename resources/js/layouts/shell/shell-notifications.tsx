import { Notification03Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { NotificationsPopover } from '@/components/notifications-popover';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

import { useShell } from './shell-context';

type ShellNotificationsProps = {
    className: string;
    dotClassName: string;
    side?: 'bottom' | 'inline-end';
};

/**
 * The bell (rail «الإشعارات» or top bar) with a Danger dot while anything is unread, opening the notifications panel.
 * The count comes from the deferred `shell_counts`; the day-grouped feed arrives with MW-1.3 / B-1.3 / A-1.3.
 */
export function ShellNotifications({
    className,
    dotClassName,
    side = 'inline-end',
}: ShellNotificationsProps) {
    const { t, i18n } = useTranslation('shell');
    const { counts } = useShell();
    const unread = counts?.notifications ?? 0;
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
                          formattedCount: formatNumber(unread, i18n.language),
                      })
                    : undefined
            }
            days={[]}
            empty={{
                title: t('notifications.empty_title'),
                description: t('notifications.empty_description'),
            }}
            trigger={
                <button type="button" aria-label={label} className={className}>
                    <Icon icon={Notification03Icon} size="md" />
                    {unread > 0 && (
                        <span aria-hidden="true" className={dotClassName} />
                    )}
                </button>
            }
        />
    );
}
