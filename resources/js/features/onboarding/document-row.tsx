import {
    AlertCircleIcon,
    CheckmarkCircle02Icon,
    File02Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { FilePickButton } from '@/features/onboarding/file-pick-button';
import { cn } from '@/lib/utils';

type DocumentRowProps = {
    label: string;
    /** The line under the name: the format and where it was uploaded, or what is wrong. */
    detail: string;
    state: 'empty' | 'uploaded' | 'error';
    onPick: (file: File) => void;
    uploading?: boolean;
};

const icons = {
    empty: { icon: File02Icon, className: 'text-icon-secondary' },
    uploaded: { icon: CheckmarkCircle02Icon, className: 'text-icon-success' },
    error: { icon: AlertCircleIcon, className: 'text-icon-destructive' },
} as const;

/**
 * Document Row (351:204): Component/Mobile/Card-Bg (Error: Background/Danger-Subtle), ps14 pe16 py14, radius 16, gap
 * 12; a 40 px Background/Surface icon tile (radius 12), the name (Body/MD/Bold) over the detail (Body/SM/Regular:
 * Text/Success uploaded, Text/Danger error) and the action: Tinted «رفع», Outline «إعادة» or Danger «إعادة التصوير».
 */
export function DocumentRow({
    label,
    detail,
    state,
    onPick,
    uploading = false,
}: DocumentRowProps) {
    const { t } = useTranslation('onboarding');
    const { icon, className } = icons[state];

    return (
        <div
            className={cn(
                'flex w-full items-center gap-3 rounded-xl py-3.5 ps-4 pe-3.5',
                state === 'error' ? 'bg-destructive-subtle' : 'bg-subtle',
            )}
        >
            <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-surface">
                <Icon icon={icon} className={className} />
            </span>
            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                <span className="text-sm font-bold text-foreground">
                    {label}
                </span>
                <span
                    className={cn(
                        'text-xs',
                        state === 'uploaded' &&
                            'text-success-subtle-foreground',
                        state === 'error' &&
                            'text-destructive-subtle-foreground',
                        state === 'empty' && 'text-muted-foreground',
                    )}
                >
                    {detail}
                </span>
            </span>
            <FilePickButton
                onPick={onPick}
                loading={uploading}
                size="sm"
                variant={
                    state === 'error'
                        ? 'destructive'
                        : state === 'uploaded'
                          ? 'outline'
                          : 'tinted'
                }
            >
                {t(
                    state === 'error'
                        ? 'retake_photo'
                        : state === 'uploaded'
                          ? 'documents.retry'
                          : 'actions.upload',
                )}
            </FilePickButton>
        </div>
    );
}
