import {
    Cancel01Icon,
    Image02Icon,
    PlusSignIcon,
} from '@hugeicons/core-free-icons';
import { useId } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

const ACCEPT = 'image/jpeg,image/png,image/webp';

export type ImageTile = { key: string; url: string; alt: string };

/**
 * The image tiles of MW-2.2 «الصور» (4103:42271, 110 px) and MW-2.4 «صورة الباقة» (4119:27082, 100 px, Background/Subtle
 * placeholders up to `slots`): each image with its remove button and the dashed add tile.
 */
export function ImageTiles({
    items,
    addLabel,
    removeLabel,
    slots = 0,
    addAt = 'end',
    busy = false,
    className = 'size-27.5',
    onAdd,
    onRemove,
}: {
    items: ImageTile[];
    addLabel: string;
    removeLabel: (alt: string) => string;
    slots?: number;
    /** The add tile's place: last (MW-2.2) or first (MW-2.4). */
    addAt?: 'start' | 'end';
    busy?: boolean;
    className?: string;
    onAdd: (files: File[]) => void;
    onRemove: (key: string) => void;
}) {
    const inputId = useId();
    const empty = Math.max(0, slots - items.length - 1);
    const addTile = (
        <li>
            <label
                htmlFor={inputId}
                className={cn(
                    'flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-border-brand bg-surface text-xs font-medium text-brand-subtle-foreground outline-none focus-within:shadow-focus hover:bg-hover',
                    busy && 'pointer-events-none opacity-60',
                    className,
                )}
            >
                <Icon
                    icon={PlusSignIcon}
                    size="md"
                    className="text-icon-brand"
                />
                {addLabel}
            </label>
            <input
                id={inputId}
                type="file"
                multiple
                accept={ACCEPT}
                className="sr-only"
                disabled={busy}
                onChange={(event) => {
                    onAdd(Array.from(event.currentTarget.files ?? []));
                    event.currentTarget.value = '';
                }}
            />
        </li>
    );

    return (
        <ul className="flex flex-wrap gap-2.5">
            {addAt === 'start' && addTile}
            {items.map((item) => (
                <li key={item.key} className="relative">
                    <img
                        src={item.url}
                        alt={item.alt}
                        className={cn(
                            'rounded-xl bg-subtle object-cover',
                            className,
                        )}
                    />
                    <Button
                        variant="secondary"
                        size="icon-sm"
                        className="absolute end-1 top-1"
                        disabled={busy}
                        aria-label={removeLabel(item.alt)}
                        onClick={() => onRemove(item.key)}
                    >
                        <Icon icon={Cancel01Icon} />
                    </Button>
                </li>
            ))}
            {Array.from({ length: empty }, (_, index) => (
                <li
                    key={`slot-${index}`}
                    aria-hidden="true"
                    className={cn(
                        'flex items-center justify-center rounded-xl bg-subtle text-icon-tertiary',
                        className,
                    )}
                >
                    <Icon icon={Image02Icon} size="lg" />
                </li>
            ))}
            {addAt === 'end' && addTile}
        </ul>
    );
}
