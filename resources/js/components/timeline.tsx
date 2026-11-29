import { useTranslation } from 'react-i18next';

import { cn } from '@/lib/utils';

export type TimelineEvent = {
    title: string;
    time?: string;
    state: 'done' | 'current' | 'upcoming';
};

const dots = {
    done: 'bg-primary',
    current: 'bg-surface inset-ring-2 inset-ring-border-brand',
    upcoming: 'bg-surface inset-ring-2 inset-ring-border-strong',
} as const;

const titles = {
    done: 'font-medium text-foreground',
    current: 'font-bold text-foreground',
    upcoming: 'font-medium text-muted-foreground',
} as const;

/**
 * Timeline Step (334:280): an order's or request's event history. Each step: a 14 px rail at the inline start (Done:
 * a Background/Brand dot and line; Current: a 2 px Border/Brand ring; Upcoming: a Border/Strong ring and a Border/Default
 * line) and the text, pb20 except the last; title Body/MD (Current bold), time Body/SM/Regular Text/Tertiary.
 */
export function Timeline({
    events,
    className,
}: {
    events: TimelineEvent[];
    className?: string;
}) {
    const { t } = useTranslation('ui');

    return (
        <ol data-slot="timeline" className={cn('flex flex-col', className)}>
            {events.map((event, index) => {
                const last = index === events.length - 1;

                return (
                    <li
                        key={`${event.title}-${index}`}
                        aria-current={
                            event.state === 'current' ? 'step' : undefined
                        }
                        className="flex gap-3"
                    >
                        <span
                            aria-hidden="true"
                            className="flex w-3.5 shrink-0 flex-col items-center pt-1"
                        >
                            <span
                                className={cn(
                                    'size-3.5 shrink-0 rounded-full',
                                    dots[event.state],
                                )}
                            />
                            {!last && (
                                <span
                                    className={cn(
                                        'w-0.5 flex-1',
                                        event.state === 'done'
                                            ? 'bg-primary'
                                            : 'bg-border',
                                    )}
                                />
                            )}
                        </span>
                        <span
                            className={cn(
                                'flex min-w-0 flex-1 flex-col gap-0.5',
                                !last && 'pb-5',
                            )}
                        >
                            <span
                                className={cn('text-sm', titles[event.state])}
                            >
                                {event.title}
                                <span className="sr-only">{` · ${t(`steps.${event.state}`)}`}</span>
                            </span>
                            {event.time !== undefined && (
                                <span className="text-xs text-muted-foreground">
                                    {event.time}
                                </span>
                            )}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}
