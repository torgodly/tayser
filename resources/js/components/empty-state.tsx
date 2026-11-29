import {
    AlertCircleIcon,
    Invoice03Icon,
    Search01Icon,
    WifiOff01Icon,
} from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';

import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Icon, type IconProps } from '@/components/ui/icon';

const kinds = {
    empty: { icon: Invoice03Icon, tone: 'brand' },
    no_results: { icon: Search01Icon, tone: 'brand' },
    error: { icon: AlertCircleIcon, tone: 'danger' },
    offline: { icon: WifiOff01Icon, tone: 'neutral' },
} as const;

type EmptyStateProps = {
    kind?: keyof typeof kinds;
    size?: 'section' | 'page';
    icon?: IconProps['icon'];
    title: ReactNode;
    description?: ReactNode;
    action?: ReactNode;
    className?: string;
};

/** The Figma Empty State (Empty, No results, Error, Offline × Section, Page): tone icon, title, description and one action. */
export function EmptyState({
    kind = 'empty',
    size = 'section',
    icon,
    title,
    description,
    action,
    className,
}: EmptyStateProps) {
    return (
        <Empty size={size} className={className}>
            <EmptyMedia tone={kinds[kind].tone}>
                <Icon icon={icon ?? kinds[kind].icon} />
            </EmptyMedia>
            <EmptyTitle>{title}</EmptyTitle>
            {description !== undefined && (
                <EmptyDescription>{description}</EmptyDescription>
            )}
            {action !== undefined && <EmptyContent>{action}</EmptyContent>}
        </Empty>
    );
}
