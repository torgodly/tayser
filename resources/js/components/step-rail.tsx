import {
    Alert02Icon,
    HourglassIcon,
    Tick02Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

export type RailStepState =
    | 'done'
    | 'current'
    | 'upcoming'
    | 'attention'
    | 'waiting';

export type RailStep = { title: string; meta?: string; state: RailStepState };

const badges = {
    done: 'bg-primary text-primary-foreground shadow-[0_0_8px_0_var(--chart-brand-glow)]',
    current:
        'bg-brand-subtle text-xs font-bold text-brand-subtle-foreground inset-ring-[1.5px] inset-ring-primary',
    upcoming: 'bg-muted text-xs font-bold text-muted-foreground',
    attention: 'bg-warning-subtle text-icon-warning',
    waiting: 'bg-info-subtle text-icon-info',
} as const;

const metas = {
    done: 'text-muted-foreground',
    current: 'text-brand-subtle-foreground',
    upcoming: 'text-muted-foreground',
    attention: 'text-warning-subtle-foreground',
    waiting: 'text-muted-foreground',
} as const;

const icons = {
    done: Tick02Icon,
    attention: Alert02Icon,
    waiting: HourglassIcon,
} as const;

/**
 * Step Rail · Shell (483:145) of Step Items · Shell (483:52): a vertical wizard rail, 248 wide items with px12, py10,
 * gap12, radius 12; the current one on Shell/Card with a Card-Border. A 28 px badge (Done: Brand + glow + tick,
 * Current: Brand-Subtle with a 1.5 px Brand ring and the number, Upcoming: Muted, Attention: Warning-Subtle alert,
 * Waiting: Info-Subtle hourglass), the title Body/MD/Bold and a Body/SM meta line in the state's colour.
 */
export function StepRail({
    steps,
    className,
}: {
    steps: RailStep[];
    className?: string;
}) {
    const { t, i18n } = useTranslation('ui');

    return (
        <ol
            data-slot="step-rail"
            className={cn('flex w-62 flex-col gap-1', className)}
        >
            {steps.map((step, index) => {
                const icon =
                    step.state in icons
                        ? icons[step.state as keyof typeof icons]
                        : null;

                return (
                    <li
                        key={step.title}
                        aria-current={
                            step.state === 'current' ? 'step' : undefined
                        }
                        className={cn(
                            'flex items-center gap-3 rounded-lg border border-transparent px-3 py-2.5',
                            step.state === 'current' &&
                                'border-shell-card-border bg-shell-card',
                        )}
                    >
                        <span
                            className={cn(
                                'flex size-7 shrink-0 items-center justify-center rounded-full',
                                badges[step.state],
                            )}
                        >
                            {icon === null ? (
                                formatNumber(index + 1, i18n.language)
                            ) : (
                                <Icon icon={icon} size={14} />
                            )}
                        </span>
                        <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                            <span
                                className={cn(
                                    'text-sm font-bold',
                                    step.state === 'upcoming'
                                        ? 'text-foreground-secondary'
                                        : 'text-foreground',
                                )}
                            >
                                {step.title}
                                <span className="sr-only">{` · ${t(`steps.${step.state}`)}`}</span>
                            </span>
                            {step.meta !== undefined && (
                                <span
                                    className={cn('text-xs', metas[step.state])}
                                >
                                    {step.meta}
                                </span>
                            )}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}
