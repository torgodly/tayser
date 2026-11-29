import { Notification03Icon } from '@hugeicons/core-free-icons';
import type { ReactElement, ReactNode } from 'react';

import { EmptyState } from '@/components/empty-state';
import {
    NotificationCard,
    type NotificationType,
} from '@/components/notification-card';
import {
    Popover,
    PopoverContent,
    PopoverTitle,
    PopoverTrigger,
} from '@/components/ui/popover';

export type NotificationEntry = {
    id: string;
    type: NotificationType;
    title: string;
    description?: string;
    time: string;
    unread: boolean;
    href?: string;
};

export type NotificationDay = { label: string; items: NotificationEntry[] };

type NotificationsPopoverProps = {
    trigger: ReactElement;
    title: string;
    summary?: string;
    days: NotificationDay[];
    empty: { title: string; description: string };
    side?: 'bottom' | 'inline-end';
    /** Called when the panel opens or closes (the caller loads the feed on open). */
    onOpenChange?: (open: boolean) => void;
    /** Shown instead of the list while loading or after an error (a skeleton, an error with retry). */
    status?: ReactNode;
    /** A link under the list («عرض كل الإشعارات»). */
    footer?: ReactNode;
};

/**
 * The notifications panel from the bell (MW-1.3, B-1.3, A-1.3): notifications grouped by day as Notification Cards,
 * each opening its target, or an empty state explaining what will arrive. Prop-driven; the caller fetches.
 */
export function NotificationsPopover({
    trigger,
    title,
    summary,
    days,
    empty,
    side = 'bottom',
    onOpenChange,
    status,
    footer,
}: NotificationsPopoverProps) {
    const hasItems = days.some((day) => day.items.length > 0);

    return (
        <Popover onOpenChange={onOpenChange}>
            <PopoverTrigger render={trigger} />
            <PopoverContent
                side={side}
                align="end"
                className="flex max-h-[min(36rem,80dvh)] w-98 flex-col gap-3 overflow-y-auto"
            >
                <div className="flex items-baseline justify-between gap-2">
                    <PopoverTitle className="text-base font-bold">
                        {title}
                    </PopoverTitle>
                    {summary !== undefined && (
                        <p className="text-xs text-muted-foreground">
                            {summary}
                        </p>
                    )}
                </div>
                {status !== undefined && status !== null ? (
                    status
                ) : hasItems ? (
                    days.map((day) => (
                        <section
                            key={day.label}
                            aria-label={day.label}
                            className="flex flex-col gap-2"
                        >
                            <h3 className="text-xs font-medium text-muted-foreground">
                                {day.label}
                            </h3>
                            {day.items.map((item) => (
                                <NotificationCard key={item.id} {...item} />
                            ))}
                        </section>
                    ))
                ) : (
                    <EmptyState
                        icon={Notification03Icon}
                        title={empty.title}
                        description={empty.description}
                    />
                )}
                {footer}
            </PopoverContent>
        </Popover>
    );
}
