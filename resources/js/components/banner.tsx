import {
    Alert02Icon,
    Cancel01Icon,
    GiftIcon,
    InformationCircleIcon,
    WifiOff01Icon,
} from '@hugeicons/core-free-icons';
import { cva, type VariantProps } from 'class-variance-authority';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Icon, type IconProps } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

const bannerVariants = cva(
    'relative flex w-full items-center justify-center gap-3 px-6 py-2.5 text-sm font-medium',
    {
        variants: {
            tone: {
                brand: 'bg-primary text-primary-foreground [--banner-close:var(--primary-foreground)] [--banner-icon:var(--primary-foreground)]',
                warning:
                    'bg-warning-subtle text-foreground [--banner-close:var(--icon-tertiary)] [--banner-icon:var(--icon-warning)]',
                danger: 'bg-destructive text-destructive-foreground [--banner-close:var(--destructive-foreground)] [--banner-icon:var(--destructive-foreground)]',
                info: 'bg-info-subtle text-foreground [--banner-close:var(--icon-tertiary)] [--banner-icon:var(--icon-info)]',
            },
        },
        defaultVariants: { tone: 'brand' },
    },
);

const toneIcons = {
    brand: GiftIcon,
    warning: Alert02Icon,
    danger: WifiOff01Icon,
    info: InformationCircleIcon,
} as const;

type BannerProps = VariantProps<typeof bannerVariants> & {
    children: ReactNode;
    action?: ReactNode;
    icon?: IconProps['icon'];
    onClose?: () => void;
    className?: string;
};

/** The Figma Banner: a full-width strip above the page (Brand, Warning, Danger, Info) with a centered message, an underlined action and a close button. */
export function Banner({
    tone,
    children,
    action,
    icon,
    onClose,
    className,
}: BannerProps) {
    const { t } = useTranslation('ui');

    return (
        <div
            role="status"
            data-slot="banner"
            className={cn(bannerVariants({ tone }), className)}
        >
            <Icon
                icon={icon ?? toneIcons[tone ?? 'brand']}
                size={18}
                className="text-(--banner-icon)"
            />
            <p>{children}</p>
            {action}
            {onClose !== undefined && (
                <button
                    type="button"
                    aria-label={t('close')}
                    onClick={onClose}
                    className="absolute end-6 flex rounded-xs text-(--banner-close) outline-none focus-visible:shadow-focus"
                >
                    <Icon icon={Cancel01Icon} size="sm" />
                </button>
            )}
        </div>
    );
}

/** The banner's call to action: Body/MD/Bold, underlined, same color as the message. */
export function BannerAction({
    className,
    ...props
}: React.ComponentProps<'button'>) {
    return (
        <button
            type="button"
            className={cn(
                'rounded-xs font-bold underline underline-offset-2 outline-none focus-visible:shadow-focus',
                className,
            )}
            {...props}
        />
    );
}
