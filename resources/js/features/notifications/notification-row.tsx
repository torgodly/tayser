import {
    Alert02Icon,
    ArrowLeft01Icon,
    CancelCircleIcon,
    CheckmarkCircle02Icon,
    InformationCircleIcon,
    Invoice01Icon,
} from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';

import {
    notificationDetails,
    notificationTitle,
    notificationType,
    type NotificationItem,
} from './notification-copy';

const icons = {
    message: Invoice01Icon,
    success: CheckmarkCircle02Icon,
    warning: Alert02Icon,
    danger: CancelCircleIcon,
    info: InformationCircleIcon,
} as const;

/**
 * One row of the MW-1.3 list (4113:17442): a plain 20 px glyph of its kind, the title (Body/MD/Bold) over the detail
 * line («اقبله خلال 24 ساعة · منذ 5 دقائق · TS-10482», Body/SM tertiary, two lines at most) and the chevron at the
 * inline end; the whole row opens its place and marks it read. Unread is said to screen readers.
 */
export function NotificationRow({ item }: { item: NotificationItem }) {
    const { t, i18n } = useTranslation('notifications');
    const body = (
        <>
            <Icon
                icon={icons[notificationType(item.kind)]}
                size="md"
                className="shrink-0 text-icon"
            />
            <span className="flex min-w-0 flex-1 flex-col gap-0.5 text-start">
                <span className="text-sm font-bold text-foreground">
                    {notificationTitle(t, item)}
                    {!item.read && (
                        <span className="sr-only">{` · ${t('unread')}`}</span>
                    )}
                </span>
                <span className="line-clamp-2 text-xs text-muted-foreground">
                    <bdi>
                        {notificationDetails(item, i18n.language, true, t)}
                    </bdi>
                </span>
            </span>
            <Icon
                icon={ArrowLeft01Icon}
                size="sm"
                className="shrink-0 text-icon-tertiary ltr:rotate-180"
            />
        </>
    );
    const rowClass =
        'flex min-h-16 w-full items-center gap-3 px-4 py-3 outline-none hover:bg-hover focus-visible:shadow-focus';

    return (
        <li className="border-b border-border-subtle last:border-b-0">
            {item.open_url === null ? (
                <div className={rowClass}>{body}</div>
            ) : (
                <Link href={item.open_url} className={rowClass}>
                    {body}
                </Link>
            )}
        </li>
    );
}
