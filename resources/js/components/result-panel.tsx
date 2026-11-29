import type { ReactNode } from 'react';

import { Icon, type IconProps } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

export type ResultTone = 'success' | 'warning' | 'danger' | 'info' | 'brand';

const circles: Record<ResultTone, string> = {
    success: 'bg-success-subtle text-icon-success',
    warning: 'bg-warning-subtle text-icon-warning',
    danger: 'bg-destructive-subtle text-icon-destructive',
    info: 'bg-info-subtle text-icon-info',
    brand: 'bg-brand-subtle text-icon-brand',
};

type ResultPanelProps = {
    tone: ResultTone;
    icon: IconProps['icon'];
    title: string;
    description: ReactNode;
    /** Details between the text and the actions (an InfoRows card). */
    children?: ReactNode;
    /** One or two buttons; each takes an equal share of the row (gap 12). */
    actions?: ReactNode;
    /** The screen's main message is announced (role="alert") when it reports a failure. */
    live?: boolean;
};

/**
 * The «Result» block of the public screens (e.g. MW-0.1 «الحساب مقفول» 4128:40063): pt110, px24, gap12, centred; an
 * 88 px circle in the tone's subtle surface with a 40 px icon, the title Heading/LG and the description
 * Body/MD/Regular Text/Secondary; then optional details and the actions row.
 */
export function ResultPanel({
    tone,
    icon,
    title,
    description,
    children,
    actions,
    live = false,
}: ResultPanelProps) {
    return (
        <>
            <section
                role={live ? 'alert' : undefined}
                className="flex w-full flex-col items-center gap-3 px-6 pt-27.5 text-center"
            >
                <span
                    aria-hidden="true"
                    className={cn(
                        'flex size-22 items-center justify-center rounded-full',
                        circles[tone],
                    )}
                >
                    <Icon icon={icon} className="size-10" />
                </span>
                <h1 className="text-2xl font-bold text-foreground">{title}</h1>
                <p className="text-sm text-foreground-secondary">
                    {description}
                </p>
            </section>
            {children}
            {actions !== undefined && (
                <div className="flex w-full gap-3 *:flex-1">{actions}</div>
            )}
        </>
    );
}
