import { useTranslation } from 'react-i18next';

import { groupByDay, type NotificationItem } from './notification-copy';
import { NotificationRow } from './notification-row';

/**
 * The notifications by day (MW-1.3 4113:17442): «اليوم», «أمس», then the date as Heading/SM, each day's rows in one
 * rounded card. Shared by the bell's drawer and the page.
 */
export function NotificationDays({
    items,
    heading = 'h3',
}: {
    items: NotificationItem[];
    heading?: 'h2' | 'h3';
}) {
    const { t, i18n } = useTranslation('notifications');
    const Heading = heading;

    return (
        <div className="flex flex-col gap-6">
            {groupByDay(items, t, i18n.language).map((day) => (
                <section
                    key={day.label}
                    aria-label={day.label}
                    className="flex flex-col gap-3"
                >
                    <Heading className="text-base font-bold text-foreground">
                        {day.label}
                    </Heading>
                    <ul className="overflow-hidden rounded-xl bg-subtle">
                        {day.items.map((item) => (
                            <NotificationRow key={item.id} item={item} />
                        ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}
