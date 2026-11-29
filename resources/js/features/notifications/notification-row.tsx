import {
    Alert02Icon,
    ArrowRight01Icon,
    CancelCircleIcon,
    CheckmarkCircle02Icon,
    InformationCircleIcon,
    Invoice01Icon,
} from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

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

const iconColors = {
    message: 'text-icon-brand',
    success: 'text-icon-success',
    warning: 'text-icon-warning',
    danger: 'text-icon-destructive',
    info: 'text-icon-secondary',
} as const;

/**
 * One row of the MW-1.3 list (4113:17442): the tone icon, the title (Body/MD/Bold) over the reference and time
 * (Body/SM/Regular tertiary), an unread dot and the chevron; the whole row opens its place and marks it read.
 */
export function NotificationRow({ item }: { item: NotificationItem }) {
    const { t, i18n } = useTranslation('notifications');
    const type = notificationType(item.kind);
    const title = notificationTitle(t, item);
    const body = (
        <>
            <Icon
                icon={icons[type]}
                size="md"
                className={cn('shrink-0', iconColors[type])}
            />
            <span className="flex min-w-0 flex-1 flex-col text-start">
                <span className="truncate text-sm font-bold text-foreground">
                    {title}
                </span>
                <span className="truncate text-xs text-muted-foreground">
                    <bdi>{notificationDetails(item, i18n.language)}</bdi>
                </span>
            </span>
            {!item.read && (
                <span className="size-2 shrink-0 rounded-full bg-primary">
                    <span className="sr-only">{t('unread')}</span>
                </span>
            )}
            <Icon
                icon={ArrowRight01Icon}
                size="sm"
                className="shrink-0 text-icon-tertiary"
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
