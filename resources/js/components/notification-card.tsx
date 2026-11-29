import {
    Alert02Icon,
    BubbleChatIcon,
    Cancel01Icon,
    CancelCircleIcon,
    CheckmarkCircle02Icon,
    InformationCircleIcon,
} from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { cva } from 'class-variance-authority';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

export type NotificationType =
    | 'message'
    | 'success'
    | 'warning'
    | 'danger'
    | 'info';

const icons = {
    message: BubbleChatIcon,
    success: CheckmarkCircle02Icon,
    warning: Alert02Icon,
    danger: CancelCircleIcon,
    info: InformationCircleIcon,
} as const;

/** Icon box: Card = 40 px Tone-Subtle with the tone icon; Toast = 44 px solid tone with an on-colour icon. */
const iconBox = cva('flex shrink-0 items-center justify-center rounded-full', {
    variants: {
        type: {
            message: 'bg-brand-subtle text-icon-brand',
            success: 'bg-success-subtle text-icon-success',
            warning: 'bg-warning-subtle text-icon-warning',
            danger: 'bg-destructive-subtle text-icon-destructive',
            info: 'bg-info-subtle text-icon-info',
        },
        look: { card: 'size-10', toast: 'size-11' },
    },
    compoundVariants: [
        {
            look: 'toast',
            type: 'message',
            className: 'bg-primary text-primary-foreground',
        },
        {
            look: 'toast',
            type: 'success',
            className: 'bg-success text-success-foreground',
        },
        {
            look: 'toast',
            type: 'warning',
            className: 'bg-warning text-primary-foreground',
        },
        {
            look: 'toast',
            type: 'danger',
            className: 'bg-destructive text-destructive-foreground',
        },
        {
            look: 'toast',
            type: 'info',
            className: 'bg-info text-info-foreground',
        },
    ],
});

const unreadDot = {
    message: 'bg-primary',
    success: 'bg-success',
    warning: 'bg-warning',
    danger: 'bg-destructive',
    info: 'bg-info',
} as const;

type NotificationCardProps = {
    type?: NotificationType;
    look?: 'card' | 'toast';
    title: string;
    description?: string;
    time: string;
    unread?: boolean;
    href?: string;
    onDismiss?: () => void;
    className?: string;
};

/**
 * Notification Card (2184:740, Global DS): Card (in the notifications panel, radius 14) or Toast (pill, radius 40);
 * 80 high, p14, gap12; Shell/Card with its border; title Body/MD/Bold, description Body/SM/Regular, time Body/XS/Medium,
 * an 8 px unread dot in the tone. With `href` the whole card opens its target.
 */
export function NotificationCard({
    type = 'message',
    look = 'card',
    title,
    description,
    time,
    unread = false,
    href,
    onDismiss,
    className,
}: NotificationCardProps) {
    const { t } = useTranslation('ui');
    const body = (
        <>
            <span className={cn(iconBox({ type, look }))}>
                <Icon icon={icons[type]} size="md" />
            </span>
            <span className="flex min-w-0 flex-1 flex-col gap-0.5 text-start">
                <span className="text-sm font-bold text-foreground">
                    {title}
                </span>
                {description !== undefined && (
                    <span className="text-xs text-foreground-secondary">
                        {description}
                    </span>
                )}
            </span>
        </>
    );

    return (
        <article
            data-slot="notification-card"
            className={cn(
                'relative flex min-h-20 gap-3 border border-shell-card-border bg-shell-card p-3.5',
                look === 'card'
                    ? 'items-start rounded-[14px]'
                    : 'items-center rounded-[40px] shadow-md',
                className,
            )}
        >
            {href === undefined ? (
                body
            ) : (
                <Link
                    href={href}
                    className="flex min-w-0 flex-1 gap-3 outline-none after:absolute after:inset-0 after:rounded-[inherit] focus-visible:after:shadow-focus"
                >
                    {body}
                </Link>
            )}
            <span className="relative flex shrink-0 flex-col items-end gap-1.5">
                {look === 'card' && onDismiss !== undefined && (
                    <button
                        type="button"
                        onClick={onDismiss}
                        aria-label={t('close')}
                        className="relative flex rounded-xs text-icon-tertiary outline-none after:absolute after:-inset-1.5 hover:text-icon focus-visible:shadow-focus"
                    >
                        <Icon icon={Cancel01Icon} size={14} />
                    </button>
                )}
                <span className="text-2xs font-medium text-muted-foreground">
                    {time}
                </span>
                {unread && (
                    <span
                        className={cn('size-2 rounded-full', unreadDot[type])}
                    >
                        <span className="sr-only">{t('unread')}</span>
                    </span>
                )}
            </span>
        </article>
    );
}
