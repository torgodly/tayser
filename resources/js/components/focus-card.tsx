import { CheckmarkCircle02Icon } from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';

import { Icon, type IconProps } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

const toneDots = {
    brand: 'bg-primary',
    warning: 'bg-warning',
    info: 'bg-info',
    danger: 'bg-destructive',
} as const;

type FocusCardProps = {
    label: string;
    value: string;
    sub?: ReactNode;
    icon: IconProps['icon'];
    /** The 8 px tone dot at the inline end of the top row (cards that need attention). */
    tone?: keyof typeof toneDots;
    /** The value in Text/Danger (a count that needs attention, e.g. MW-2.0 «غير متاحة للتقسيط»). */
    valueTone?: 'danger';
    /** A card that doubles as a filter (MW-2.0 KPI tabs): a pressed button; selected draws the 2 px brand frame. */
    onSelect?: () => void;
    selected?: boolean;
    /** Selected shows only the frame and fill; the label keeps Text/Secondary and no check is added (MW-3.0 4147:60926). */
    frameOnly?: boolean;
    className?: string;
};

/**
 * Focus card (list pages' KPI strip, e.g. MW-1.2 4132:41719): Shell/Card, radius 14, px16 py14, gap 4; the top row
 * holds the 18 px icon and Body/MD/Medium label at the start and an optional tone dot at the end; a Heading/LG value
 * and a Body/SM/Regular tertiary line. As a filter (MW-2.0 4103:41330) the selected card is Background/Brand-Subtle
 * with a 2 px Border/Brand frame and a Text/Brand label; without a tone it shows checkmark-circle-02 at the end.
 */
export function FocusCard({
    label,
    value,
    sub,
    icon,
    tone,
    valueTone,
    onSelect,
    selected = false,
    frameOnly = false,
    className,
}: FocusCardProps) {
    const asFilter = onSelect !== undefined;
    const Root = asFilter ? 'button' : 'article';
    const Label = asFilter ? 'span' : 'h3';
    const Line = asFilter ? 'span' : 'p';

    return (
        <Root
            data-slot="focus-card"
            {...(!asFilter
                ? {}
                : {
                      type: 'button',
                      onClick: onSelect,
                      'aria-pressed': selected,
                  })}
            className={cn(
                'flex min-w-0 flex-col gap-1 rounded-[14px] border border-shell-card-border bg-shell-card px-4 py-3.5 text-start',
                asFilter &&
                    'cursor-pointer outline-none hover:bg-hover focus-visible:shadow-focus',
                selected &&
                    'border-border-brand bg-brand-subtle ring-1 ring-border-brand ring-inset hover:bg-brand-subtle',
                className,
            )}
        >
            <div className="flex w-full items-center gap-2">
                <Icon icon={icon} size={18} className="text-icon-secondary" />
                <Label
                    className={cn(
                        'flex-1 truncate text-sm font-medium text-foreground-secondary',
                        selected &&
                            !frameOnly &&
                            'text-brand-subtle-foreground',
                    )}
                >
                    {label}
                </Label>
                {tone !== undefined && (
                    <span
                        aria-hidden="true"
                        className={cn('size-2 rounded-full', toneDots[tone])}
                    />
                )}
                {tone === undefined && selected && !frameOnly && (
                    <Icon
                        icon={CheckmarkCircle02Icon}
                        size={18}
                        className="text-icon-brand"
                    />
                )}
            </div>
            <Line
                className={cn(
                    'text-2xl font-bold text-foreground tabular-nums',
                    valueTone === 'danger' &&
                        'text-destructive-subtle-foreground',
                )}
            >
                <bdi>{value}</bdi>
            </Line>
            {sub !== undefined && (
                <Line className="truncate text-xs text-muted-foreground">
                    {sub}
                </Line>
            )}
        </Root>
    );
}
