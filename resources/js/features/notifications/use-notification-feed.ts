import { useHttp } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import type { NotificationDay } from '@/components/notifications-popover';

import {
    groupByDay,
    notificationDetails,
    notificationTime,
    notificationTitle,
    notificationType,
    type NotificationItem,
} from './notification-copy';

type Feed = { items: NotificationItem[]; unread: number };

/**
 * The bell's feed (MW-1.3): fetched from the portal's feed URL each time the panel opens, grouped by day as
 * Notification Card entries. `null` URL (a portal without notifications yet) keeps the empty state.
 */
export function useNotificationFeed(feedUrl: string | null) {
    const { t, i18n } = useTranslation('notifications');
    const http = useHttp<Record<string, never>, Feed>({});
    const [failed, setFailed] = useState(false);
    const load = () => {
        if (feedUrl === null) {
            return;
        }

        setFailed(false);
        http.get(feedUrl, {
            onHttpException: () => {
                setFailed(true);

                return false;
            },
            onNetworkError: () => {
                setFailed(true);

                return false;
            },
        }).catch(() => undefined);
    };
    const feed = http.response;
    const days: NotificationDay[] =
        feed === null
            ? []
            : groupByDay(feed.items, t, i18n.language).map((day) => ({
                  label: day.label,
                  items: day.items.map((item) => ({
                      id: item.id,
                      type: notificationType(item.kind),
                      title: notificationTitle(t, item),
                      description: notificationDetails(
                          item,
                          i18n.language,
                          false,
                      ),
                      time: notificationTime(item, i18n.language),
                      unread: !item.read,
                      href: item.open_url ?? undefined,
                  })),
              }));

    return {
        load,
        days,
        items: feed?.items ?? [],
        loaded: feed !== null,
        unread: feed?.unread ?? null,
        loading: http.processing && feed === null,
        failed,
    };
}
