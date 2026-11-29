import {
    Clock01Icon,
    Files01Icon,
    FilterIcon,
    LockKeyIcon,
    MessageMultiple01Icon,
    Notification03Icon,
} from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';
import type { IconProps } from '@/components/ui/icon';

const presets = {
    list: { kind: 'empty', icon: undefined },
    no_results: { kind: 'no_results', icon: undefined },
    filtered: { kind: 'no_results', icon: FilterIcon },
    offline: { kind: 'offline', icon: undefined },
    error: { kind: 'error', icon: undefined },
    notifications: { kind: 'empty', icon: Notification03Icon },
    conversations: { kind: 'empty', icon: MessageMultiple01Icon },
    documents: { kind: 'empty', icon: Files01Icon },
    no_access: { kind: 'empty', icon: LockKeyIcon },
    coming_soon: { kind: 'empty', icon: Clock01Icon },
} as const satisfies Record<
    string,
    {
        kind: 'empty' | 'no_results' | 'offline' | 'error';
        icon: IconProps['icon'] | undefined;
    }
>;

export type EmptyPreset = keyof typeof presets;

type EmptyStatePresetProps = {
    preset: EmptyPreset;
    size?: 'section' | 'page';
    /** Overrides the preset copy where the context knows better ("لا توجد طلبات اليوم"). */
    title?: string;
    description?: string;
    action?: ReactNode;
    className?: string;
};

/**
 * Empty State presets per context (317:253): a list with nothing yet, no search results, filters that match nothing,
 * offline (last saved data), an error with retry, no notifications / conversations / documents, no access, and pages
 * coming soon. Each says what will appear and what to do; pass `action` for the one next step.
 */
export function EmptyStatePreset({
    preset,
    size = 'section',
    title,
    description,
    action,
    className,
}: EmptyStatePresetProps) {
    const { t } = useTranslation('ui');
    const config = presets[preset];

    return (
        <EmptyState
            kind={config.kind}
            icon={config.icon}
            size={size}
            title={title ?? t(`empty.${preset}.title`)}
            description={description ?? t(`empty.${preset}.description`)}
            action={action}
            className={className}
        />
    );
}
