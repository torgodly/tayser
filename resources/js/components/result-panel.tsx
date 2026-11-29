import { cva, type VariantProps } from 'class-variance-authority';
import type { ReactNode } from 'react';

import { Icon, type IconProps } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

export type ResultTone = 'success' | 'warning' | 'danger' | 'info' | 'brand';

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

const blockVariants = cva(
    'flex w-full flex-col items-center gap-3 text-center',
    {
        variants: {
            /** `screen`: a public screen's main message (4128:40063, pt110 px24, h1); `inline`: inside a window (4132:41947, pt8). */
            layout: { inline: 'pt-2', screen: 'px-6 pt-27.5' },
        },
        defaultVariants: { layout: 'inline' },
    },
);

type ResultPanelProps = VariantProps<typeof circleVariants> &
    VariantProps<typeof blockVariants> & {
        icon: IconProps['icon'];
        /** Omitted when the window's title already says it («تم التسليم»). */
        title?: string;
        description?: ReactNode;
        /** Details between the text and the actions (an InfoRows card). */
        children?: ReactNode;
        /** One or two buttons; each takes an equal share of the row (gap 12). */
        actions?: ReactNode;
        /** Announce the message (role="alert") when it reports a failure. */
        live?: boolean;
        className?: string;
    };

/**
 * The centred «Result» block: an 88 px tone circle with a 40 px icon, a Heading/LG title and a Body/MD/Regular
 * secondary description (gap 12), then optional details and an actions row. The title can take focus
 * (`data-step-focus`), so a flow that changes step moves focus to it.
 */
export function ResultPanel({
    icon,
    tone,
    layout,
    title,
    description,
    children,
    actions,
    live = false,
    className,
}: ResultPanelProps) {
    const Title = layout === 'screen' ? 'h1' : 'p';

    return (
        <>
            <section
                role={live ? 'alert' : undefined}
                data-slot="result-panel"
                className={cn(blockVariants({ layout }), className)}
            >
                <span aria-hidden="true" className={circleVariants({ tone })}>
                    <Icon icon={icon} className="size-10" />
                </span>
                {title !== undefined && (
                    <Title
                        tabIndex={-1}
                        data-step-focus=""
                        className="text-2xl font-bold text-foreground outline-none"
                    >
                        {title}
                    </Title>
                )}
                {description !== undefined && (
                    <p className="text-sm text-foreground-secondary">
                        {description}
                    </p>
                )}
            </section>
            {children}
            {actions !== undefined && (
                <div className="flex w-full gap-3 *:flex-1">{actions}</div>
            )}
        </>
    );
}
