import { cva, type VariantProps } from 'class-variance-authority';
import type { ReactNode } from 'react';

import { Icon, type IconProps } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

const circleVariants = cva(
    'flex size-22 shrink-0 items-center justify-center rounded-full',
    {
        variants: {
            tone: {
                success: 'bg-success-subtle text-icon-success',
                warning: 'bg-warning-subtle text-icon-warning',
                danger: 'bg-destructive-subtle text-icon-destructive',
                info: 'bg-info-subtle text-icon-info',
                brand: 'bg-brand-subtle text-icon-brand',
            },
        },
        defaultVariants: { tone: 'info' },
    },
);

type ResultPanelProps = VariantProps<typeof circleVariants> & {
    icon: IconProps['icon'];
    /** Omitted when the window's title already says it («تم التسليم»). */
    title?: string;
    description?: ReactNode;
    className?: string;
};

/**
 * The centred outcome block of the result windows and panels (MW-1.2 / MW-1.4 «Result», 4132:41947): an 88 px tone
 * circle with a 40 px icon, a Heading/LG title and a Body/MD/Regular secondary description, gap 12, pt8.
 */
export function ResultPanel({
    icon,
    tone,
    title,
    description,
    className,
}: ResultPanelProps) {
    return (
        <div
            data-slot="result-panel"
            className={cn(
                'flex flex-col items-center gap-3 pt-2 text-center',
                className,
            )}
        >
            <span aria-hidden="true" className={circleVariants({ tone })}>
                <Icon icon={icon} className="size-10" />
            </span>
            {title !== undefined && (
                <p className="text-2xl font-bold text-foreground">{title}</p>
            )}
            {description !== undefined && (
                <p className="text-sm text-foreground-secondary">
                    {description}
                </p>
            )}
        </div>
    );
}
