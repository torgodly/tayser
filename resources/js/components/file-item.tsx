import {
    Cancel01Icon,
    Delete02Icon,
    Image01Icon,
    ReloadIcon,
} from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Icon, type IconProps } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

type FileItemProps = {
    name: string;
    state: 'uploading' | 'done' | 'error';
    progress?: number;
    meta?: ReactNode;
    icon?: IconProps['icon'];
    onCancel?: () => void;
    onRemove?: () => void;
    onRetry?: () => void;
    className?: string;
};

/** The Figma File Item (Uploading / Done / Error): file tile, name, progress or status line, and one action (cancel, delete, retry). */
export function FileItem({
    name,
    state,
    progress = 0,
    meta,
    icon = Image01Icon,
    onCancel,
    onRemove,
    onRetry,
    className,
}: FileItemProps) {
    const { t, i18n } = useTranslation('ui');
    const isError = state === 'error';
    const action = {
        uploading: {
            icon: Cancel01Icon,
            label: t('upload.cancel'),
            run: onCancel,
        },
        done: { icon: Delete02Icon, label: t('upload.remove'), run: onRemove },
        error: { icon: ReloadIcon, label: t('upload.retry'), run: onRetry },
    }[state];

    return (
        <div
            data-slot="file-item"
            data-state={state}
            className={cn(
                'flex h-16 w-full items-center gap-3 rounded-[10px] border border-border bg-surface px-3.5 py-3',
                isError && 'border-border-destructive',
                className,
            )}
        >
            <span
                className={cn(
                    'flex size-10 shrink-0 items-center justify-center rounded-md bg-brand-subtle text-icon-brand',
                    isError && 'bg-destructive-subtle text-icon-destructive',
                )}
            >
                <Icon icon={icon} />
            </span>
            <div className="flex min-w-0 flex-1 flex-col gap-1">
                <p className="truncate text-sm font-medium text-foreground">
                    <bdi>{name}</bdi>
                </p>
                {state === 'uploading' ? (
                    <div className="flex items-center gap-2">
                        <div
                            role="progressbar"
                            aria-label={name}
                            aria-valuemin={0}
                            aria-valuemax={100}
                            aria-valuenow={progress}
                            className="h-1 flex-1 overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                className="h-full rounded-full bg-primary transition-[width] duration-250 ease-standard"
                                style={{ width: `${progress}%` }}
                            />
                        </div>
                        <span className="text-xs font-medium text-muted-foreground tabular-nums">
                            {formatNumber(progress / 100, i18n.language, {
                                style: 'percent',
                            })}
                        </span>
                    </div>
                ) : (
                    <p
                        className={cn(
                            'text-xs text-success-subtle-foreground',
                            isError && 'text-destructive-subtle-foreground',
                        )}
                    >
                        {meta}
                    </p>
                )}
            </div>
            {action.run !== undefined && (
                <button
                    type="button"
                    aria-label={action.label}
                    onClick={action.run}
                    className={cn(
                        'flex rounded-xs text-icon-tertiary outline-none hover:text-icon focus-visible:shadow-focus',
                        isError && 'text-icon-destructive',
                    )}
                >
                    <Icon icon={action.icon} size={18} />
                </button>
            )}
        </div>
    );
}
