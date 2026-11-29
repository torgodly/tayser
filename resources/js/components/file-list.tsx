import type { ComponentProps } from 'react';

import { FileItem } from '@/components/file-item';
import { cn } from '@/lib/utils';

export type FileListEntry = ComponentProps<typeof FileItem> & { id: string };

type FileListProps = {
    /** Names the list ("مستندات الطلب"). */
    label: string;
    files: FileListEntry[];
    className?: string;
};

/** A document list of File Items (327:139), 8 px apart, as a labelled list for screen readers. */
export function FileList({ label, files, className }: FileListProps) {
    return (
        <ul
            aria-label={label}
            data-slot="file-list"
            className={cn('flex flex-col gap-2', className)}
        >
            {files.map(({ id, ...file }) => (
                <li key={id}>
                    <FileItem {...file} />
                </li>
            ))}
        </ul>
    );
}
