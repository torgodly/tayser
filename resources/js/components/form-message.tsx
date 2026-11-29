import { AlertCircleIcon } from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';

import { Icon } from '@/components/ui/icon';

/**
 * A form-level error that belongs to no single field (a list, a group of options, a refused step): the FieldError
 * look (Body/SM, Text/Danger, 14 px alert-circle), announced when it appears.
 */
export function FormMessage({ children }: { children: ReactNode }) {
    return (
        <p
            role="alert"
            className="flex w-full items-center gap-1 text-xs text-destructive-subtle-foreground"
        >
            <Icon
                icon={AlertCircleIcon}
                size={14}
                className="text-icon-destructive"
            />
            <span>{children}</span>
        </p>
    );
}
