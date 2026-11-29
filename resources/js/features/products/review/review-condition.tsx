import {
    CancelCircleIcon,
    CheckmarkCircle02Icon,
} from '@hugeicons/core-free-icons';

import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

/**
 * One publishing condition in «قبل النشر» (MW-2.2 4119:26344): a Background/Subtle row (Background/Danger-Subtle when
 * unmet), radius 12; the check or cross icon at the start, then the title and its detail.
 */
export function ReviewCondition({
    met,
    title,
    detail,
    state,
}: {
    met: boolean;
    title: string;
    detail: string;
    state: string;
}) {
    return (
        <li
            className={cn(
                'flex items-center gap-3 rounded-xl px-4 py-3.5',
                met ? 'bg-subtle' : 'bg-destructive-subtle',
            )}
        >
            <Icon
                icon={met ? CheckmarkCircle02Icon : CancelCircleIcon}
                size="md"
                className={met ? 'text-icon-success' : 'text-icon-destructive'}
            />
            <span className="flex flex-1 flex-col gap-0.5">
                <span className="text-sm font-bold text-foreground">
                    {title}
                </span>
                <bdi
                    className={cn(
                        'text-xs',
                        met
                            ? 'text-muted-foreground'
                            : 'text-destructive-subtle-foreground',
                    )}
                >
                    {detail}
                </bdi>
            </span>
            <span className="sr-only">{state}</span>
        </li>
    );
}
