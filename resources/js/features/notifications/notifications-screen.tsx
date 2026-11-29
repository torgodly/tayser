import { Notification03Icon, Tick02Icon } from '@hugeicons/core-free-icons';
import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { EmptyStatePreset } from '@/components/empty-state-preset';
import { PanelPage } from '@/components/panel-page';
import {
    ServerPagination,
    type PageMeta,
} from '@/components/server-pagination';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { groupByDay, type NotificationItem } from './notification-copy';
import { NotificationRow } from './notification-row';

export type NotificationsScreenProps = {
    notifications: PageMeta & { data: NotificationItem[] };
    unread: number;
};

/**
 * MW-1.3 «الإشعارات» (4113:17442, empty 4132:43732): the user's notifications grouped by day («اليوم», «أمس»), each
 * opening its place; «تحديد الكل كمقروء» while any is unread; 20 a page.
 */
export function NotificationsScreen({
    notifications,
    unread,
}: NotificationsScreenProps) {
    const { t, i18n } = useTranslation('notifications');
    const { data, ...meta } = notifications;
    const days = groupByDay(data, t, i18n.language);

    return (
        <PanelPage
            title={t('title')}
            icon={Notification03Icon}
            description={
                unread > 0
                    ? t('description_unread', {
                          count: unread,
                          formattedCount: formatNumber(unread, i18n.language),
                      })
                    : t('description_none')
            }
            actions={
                unread > 0 && (
                    <Form {...merchant.notifications.read.form()}>
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="outline"
                                loading={processing}
                            >
                                <Icon icon={Tick02Icon} />
                                {t('mark_all_read')}
                            </Button>
                        )}
                    </Form>
                )
            }
            contentClassName="max-w-3xl"
        >
            {data.length === 0 ? (
                <EmptyStatePreset
                    preset="notifications"
                    size="page"
                    title={t('empty_title')}
                    description={t('empty_description')}
                />
            ) : (
                <>
                    {days.map((day) => (
                        <section
                            key={day.label}
                            aria-label={day.label}
                            className="flex flex-col gap-3"
                        >
                            <h2 className="text-base font-bold text-foreground">
                                {day.label}
                            </h2>
                            <ul className="overflow-hidden rounded-[14px] border border-shell-card-border bg-shell-card">
                                {day.items.map((item) => (
                                    <NotificationRow
                                        key={item.id}
                                        item={item}
                                    />
                                ))}
                            </ul>
                        </section>
                    ))}
                    {meta.last_page > 1 && (
                        <ServerPagination
                            meta={meta}
                            url={merchant.notifications.index.url()}
                            query={{}}
                        />
                    )}
                </>
            )}
        </PanelPage>
    );
}
