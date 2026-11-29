import { AlertCircleIcon, Upload04Icon } from '@hugeicons/core-free-icons';
import {
    useId,
    useState,
    type DragEvent,
    type KeyboardEvent,
    type ReactNode,
} from 'react';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

export type FileRejection = { file: File; reason: 'size' | 'type' };

type FileDropzoneProps = {
    action: ReactNode;
    hint: ReactNode;
    /** MIME types (`image/png`), wildcards (`image/*`) or extensions (`.pdf`), as the native `accept`. */
    accept?: string[];
    maxSizeBytes?: number;
    multiple?: boolean;
    disabled?: boolean;
    /** A server or consumer error; it replaces the dropzone's own type and size messages. */
    error?: ReactNode;
    onFilesAccepted: (files: File[]) => void;
    onFilesRejected?: (rejections: FileRejection[]) => void;
    className?: string;
};

const BYTES_PER_MB = 1024 * 1024;

/** Whether a file matches one `accept` entry: an extension, a `type/*` wildcard or an exact MIME type. */
function matchesAccept(file: File, entry: string): boolean {
    const rule = entry.trim().toLowerCase();

    if (rule.startsWith('.')) {
        return file.name.toLowerCase().endsWith(rule);
    }

    if (rule.endsWith('/*')) {
        return file.type.toLowerCase().startsWith(rule.slice(0, -1));
    }

    return file.type.toLowerCase() === rule;
}

function rejectionOf(
    file: File,
    accept: string[],
    maxSizeBytes: number | undefined,
): FileRejection | null {
    if (
        accept.length > 0 &&
        !accept.some((entry) => matchesAccept(file, entry))
    ) {
        return { file, reason: 'type' };
    }

    if (maxSizeBytes !== undefined && file.size > maxSizeBytes) {
        return { file, reason: 'size' };
    }

    return null;
}

/** The dashed 1.5 px outline as an SVG stroke, because Chromium floors a 1.5 px CSS border to 1 px. */
function DashedOutline() {
    return (
        <svg
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 size-full overflow-visible text-border-strong transition-colors duration-150 ease-standard group-hover/dropzone:text-border-brand group-data-dragging/dropzone:text-border-brand group-data-invalid/dropzone:text-border-destructive group-data-disabled/dropzone:text-border-strong"
        >
            <rect
                x="0.75"
                y="0.75"
                rx="11.25"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.5"
                strokeDasharray="4 3"
                style={{
                    width: 'calc(100% - 1.5px)',
                    height: 'calc(100% - 1.5px)',
                }}
            />
        </svg>
    );
}

/**
 * The Figma Dropzone (Default / Hover / Error): click, press Enter or Space, or drop files. Type (MIME, wildcard or
 * extension) and size are checked before `onFilesAccepted`; a rejection shows and announces its own message unless
 * `error` is set. A disabled dropzone ignores drops instead of letting the browser open the file.
 */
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
    const { t, i18n } = useTranslation('ui');
    const inputId = useId();
    const [dragging, setDragging] = useState(false);
    const [rejection, setRejection] = useState<FileRejection['reason'] | null>(
        null,
    );
    const ownError =
        rejection === 'size' && maxSizeBytes !== undefined
            ? t('upload.size_error', {
                  size: formatNumber(
                      maxSizeBytes / BYTES_PER_MB,
                      i18n.language,
                      {
                          maximumFractionDigits: 1,
                      },
                  ),
              })
            : rejection === 'type'
              ? t('upload.type_error')
              : null;
    const message =
        error !== undefined && error !== null && error !== false
            ? error
            : ownError;
    const hasError = message !== null;

    const handleFiles = (list: FileList | null) => {
        const files = Array.from(list ?? []).slice(0, multiple ? undefined : 1);
        const rejected = files
            .map((file) => rejectionOf(file, accept, maxSizeBytes))
            .filter((item) => item !== null);
        const accepted = files.filter(
            (file) => !rejected.some((item) => item.file === file),
        );

        setRejection(rejected[0]?.reason ?? null);

        if (rejected.length > 0) {
            onFilesRejected?.(rejected);
        }

        if (accepted.length > 0) {
            onFilesAccepted(accepted);
        }
    };

    const onDragOver = (event: DragEvent<HTMLLabelElement>) => {
        event.preventDefault();
        event.dataTransfer.dropEffect = disabled ? 'none' : 'copy';
        setDragging(!disabled);
    };

    const onDrop = (event: DragEvent<HTMLLabelElement>) => {
        event.preventDefault();
        setDragging(false);

        if (!disabled) {
            handleFiles(event.dataTransfer.files);
        }
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === ' ') {
            event.preventDefault();
            event.currentTarget.click();
        }
    };

    return (
        <label
            htmlFor={inputId}
            data-slot="file-dropzone"
            data-dragging={dragging || undefined}
            data-invalid={hasError || undefined}
            data-disabled={disabled || undefined}
            onDragOver={onDragOver}
            onDragLeave={() => setDragging(false)}
            onDrop={onDrop}
            className={cn(
                'group/dropzone relative flex w-full cursor-pointer flex-col items-center gap-2 rounded-lg bg-subtle px-6 py-7 text-center transition-colors duration-150 ease-standard not-data-disabled:hover:bg-brand-subtle has-focus-visible:shadow-focus data-dragging:bg-brand-subtle data-invalid:bg-destructive-subtle data-disabled:cursor-not-allowed data-disabled:opacity-60',
                className,
            )}
        >
            <DashedOutline />
            <span className="flex size-11 items-center justify-center rounded-full border border-border bg-surface text-icon-brand">
                <Icon
                    icon={hasError ? AlertCircleIcon : Upload04Icon}
                    className={cn(hasError && 'text-icon-destructive')}
                />
            </span>
            <span
                id={`${inputId}-label`}
                className="flex flex-wrap justify-center gap-x-1 text-sm text-foreground-secondary"
            >
                <span className="font-bold text-brand-subtle-foreground">
                    {action}
                </span>
                <span>{t('upload.or_drag')}</span>
            </span>
            <span
                id={`${inputId}-message`}
                aria-live="polite"
                className={cn(
                    'text-xs text-muted-foreground',
                    hasError && 'text-destructive-subtle-foreground',
                )}
            >
                {hasError ? message : hint}
            </span>
            <input
                id={inputId}
                type="file"
                className="sr-only"
                accept={accept.join(',') || undefined}
                multiple={multiple}
                disabled={disabled}
                aria-labelledby={`${inputId}-label`}
                aria-describedby={`${inputId}-message`}
                aria-invalid={hasError || undefined}
                onKeyDown={onKeyDown}
                onChange={(event) => {
                    handleFiles(event.target.files);
                    event.target.value = '';
                }}
            />
        </label>
    );
}
