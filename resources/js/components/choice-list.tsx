import { Tick02Icon } from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';

import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

export type Choice<T extends string> = {
    value: T;
    label: ReactNode;
    /** A second Body/SM line («متاح · سلّم طلبين اليوم», «110.00 د.ل»). */
    description?: ReactNode;
    disabled?: boolean;
};

/**
 * The windows' pick list (MW-3.2 «لماذا ترفض الطلب؟» 4148:57669, MW-4.1 «تعيين سائق» 4160:66271, MW-4.2, MW-4.4
 * «تسوية فرق الكاش»): full-width rows (radius 8, px16, min 48 high, Body/MD/Medium) that press to choose; the chosen
 * row is Brand/Subtle with Text/Brand and a tick at the inline end.
 */
export function ChoiceList<T extends string>({
    choices,
    chosen,
    onChoose,
    label,
    className,
}: {
    choices: Choice<T>[];
    chosen: T | null;
    onChoose: (value: T) => void;
    label?: string;
    className?: string;
}) {
    return (
        <ul
            aria-label={label}
            className={cn('flex flex-col gap-0.5', className)}
        >
            {choices.map((choice) => (
                <li key={choice.value}>
                    <button
                        type="button"
                        aria-pressed={chosen === choice.value}
                        disabled={choice.disabled}
                        onClick={() => onChoose(choice.value)}
                        className="flex min-h-12 w-full items-center gap-3 rounded-lg px-4 py-2 text-start text-sm font-medium text-foreground outline-none hover:bg-hover focus-visible:shadow-focus disabled:opacity-50 aria-pressed:bg-brand-subtle aria-pressed:text-brand-subtle-foreground aria-pressed:hover:bg-brand-subtle"
                    >
                        <span className="flex flex-1 flex-col items-start gap-0.5">
                            <span>{choice.label}</span>
                            {choice.description !== undefined && (
                                <span className="text-xs font-normal text-foreground-secondary">
                                    {choice.description}
                                </span>
                            )}
                        </span>
                        {chosen === choice.value && (
                            <Icon icon={Tick02Icon} size="sm" />
                        )}
                    </button>
                </li>
            ))}
        </ul>
    );
}
