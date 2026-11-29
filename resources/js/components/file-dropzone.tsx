import { AlertCircleIcon, Upload04Icon } from '@hugeicons/core-free-icons';
import { useId, useState, type DragEvent, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

export type FileRejection = { file: File; reason: 'size' | 'type' };

type FileDropzoneProps = {
    action: ReactNode;
    hint: ReactNode;
    accept?: string[];
    maxSizeBytes?: number;
    multiple?: boolean;
    disabled?: boolean;
    error?: ReactNode;
    onFilesAccepted: (files: File[]) => void;
    onFilesRejected?: (rejections: FileRejection[]) => void;
    className?: string;
};

function rejectionOf(
    file: File,
    accept: string[],
    maxSizeBytes: number | undefined,
): FileRejection | null {
    if (accept.length > 0 && !accept.includes(file.type)) {
        return { file, reason: 'type' };
    }

    if (maxSizeBytes !== undefined && file.size > maxSizeBytes) {
        return { file, reason: 'size' };
    }

    return null;
}

/** The Figma Dropzone (Default / Hover / Error): click or drop files; type and size are checked before `onFilesAccepted`. */
export function FileDropzone({
    action,
    hint,
    accept = [],
    maxSizeBytes,
    multiple = false,
    disabled = false,
    error,
    onFilesAccepted,
    onFilesRejected,
    className,
}: FileDropzoneProps) {
    const { t } = useTranslation('ui');
    const inputId = useId();
    const [dragging, setDragging] = useState(false);
    const hasError = error !== undefined && error !== null && error !== false;

    const handleFiles = (list: FileList | null) => {
        const files = Array.from(list ?? []).slice(0, multiple ? undefined : 1);
        const rejected = files
            .map((file) => rejectionOf(file, accept, maxSizeBytes))
            .filter((rejection) => rejection !== null);
        const accepted = files.filter(
            (file) => !rejected.some((rejection) => rejection.file === file),
        );

        if (rejected.length > 0) {
            onFilesRejected?.(rejected);
        }

        if (accepted.length > 0) {
            onFilesAccepted(accepted);
        }
    };

    const onDrop = (event: DragEvent<HTMLLabelElement>) => {
        event.preventDefault();
        setDragging(false);
        handleFiles(event.dataTransfer.files);
    };

    return (
        <label
            htmlFor={inputId}
            data-slot="file-dropzone"
            data-dragging={dragging || undefined}
            data-invalid={hasError || undefined}
            onDragOver={(event) => {
                event.preventDefault();
                setDragging(!disabled);
            }}
            onDragLeave={() => setDragging(false)}
            onDrop={disabled ? undefined : onDrop}
            className={cn(
                'flex w-full cursor-pointer flex-col items-center gap-2 rounded-lg border-[1.5px] border-dashed border-border-strong bg-subtle px-6 py-7 text-center transition-colors duration-150 ease-standard hover:border-border-brand hover:bg-brand-subtle has-focus-visible:shadow-focus data-dragging:border-border-brand data-dragging:bg-brand-subtle data-invalid:border-border-destructive data-invalid:bg-destructive-subtle',
                disabled && 'pointer-events-none opacity-60',
                className,
            )}
        >
            <span className="flex size-11 items-center justify-center rounded-full border border-border bg-surface text-icon-brand">
                <Icon
                    icon={hasError ? AlertCircleIcon : Upload04Icon}
                    className={cn(hasError && 'text-icon-destructive')}
                />
            </span>
            <span className="flex flex-wrap justify-center gap-x-1 text-sm text-foreground-secondary">
                <span className="font-bold text-brand-subtle-foreground">
                    {action}
                </span>
                <span>{t('upload.or_drag')}</span>
            </span>
            <span
                className={cn(
                    'text-xs text-muted-foreground',
                    hasError && 'text-destructive-subtle-foreground',
                )}
                role={hasError ? 'alert' : undefined}
            >
                {hasError ? error : hint}
            </span>
            <input
                id={inputId}
                type="file"
                className="sr-only"
                accept={accept.join(',') || undefined}
                multiple={multiple}
                disabled={disabled}
                onChange={(event) => {
                    handleFiles(event.target.files);
                    event.target.value = '';
                }}
            />
        </label>
    );
}
