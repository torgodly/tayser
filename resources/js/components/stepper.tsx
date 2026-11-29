import { Tick02Icon } from '@hugeicons/core-free-icons';
import { Fragment } from 'react';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

type StepperProps = {
    steps: string[];
    /** Zero-based index of the current step; steps before it are done. */
    current: number;
    className?: string;
};

type StepState = 'done' | 'current' | 'upcoming';

const dotStates = {
    done: 'bg-primary text-primary-foreground',
    current:
        'border-2 border-border-brand bg-surface text-xs font-bold text-brand-subtle-foreground',
    upcoming: 'bg-muted text-xs font-bold text-muted-foreground',
} as const;

const labelStates = {
    done: 'font-medium text-foreground',
    current: 'font-bold text-foreground',
    upcoming: 'font-medium text-muted-foreground',
} as const;

/**
 * Steps (317:188, .Step 317:101): a horizontal row, gap12; each step a 28 px dot (Done: Brand with a 14 px tick;
 * Current: Surface with a 2 px Border/Brand and the number; Upcoming: Muted) and a Body/MD label; flexible 2 px
 * connectors (Background/Brand once passed, else Border/Default). The first step sits at the inline start.
 */
export function Stepper({ steps, current, className }: StepperProps) {
    const { t, i18n } = useTranslation('ui');
    const stateOf = (index: number): StepState =>
        index < current ? 'done' : index === current ? 'current' : 'upcoming';

    return (
        <ol
            data-slot="stepper"
            className={cn('flex min-h-8 items-center gap-3', className)}
        >
            {steps.map((label, index) => {
                const state = stateOf(index);

                return (
                    <Fragment key={label}>
                        {index > 0 && (
                            <li
                                aria-hidden="true"
                                className={cn(
                                    'h-0.5 min-w-4 flex-1 rounded-full',
                                    index <= current
                                        ? 'bg-primary'
                                        : 'bg-border',
                                )}
                            />
                        )}
                        <li
                            aria-current={
                                state === 'current' ? 'step' : undefined
                            }
                            className="flex shrink-0 items-center gap-2"
                        >
                            <span
                                className={cn(
                                    'flex size-7 items-center justify-center rounded-full',
                                    dotStates[state],
                                )}
                            >
                                {state === 'done' ? (
                                    <Icon icon={Tick02Icon} size={14} />
                                ) : (
                                    formatNumber(index + 1, i18n.language)
                                )}
                            </span>
                            <span className={cn('text-sm', labelStates[state])}>
                                {label}
                                {state === 'done' && (
                                    <span className="sr-only">
                                        {t('steps.done')}
                                    </span>
                                )}
                            </span>
                        </li>
                    </Fragment>
                );
            })}
        </ol>
    );
}
