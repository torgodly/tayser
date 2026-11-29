import { Image01Icon } from '@hugeicons/core-free-icons';

import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

/** A product's first image (served by merchant.products.images.show), or a muted placeholder: radius 8, cover. */
export function ProductThumb({
    src,
    className,
}: {
    src: string | null;
    className?: string;
}) {
    return src === null ? (
        <span
            aria-hidden="true"
            className={cn(
                'flex size-10 shrink-0 items-center justify-center rounded-md bg-muted text-icon-tertiary',
                className,
            )}
        >
            <Icon icon={Image01Icon} size="sm" />
        </span>
    ) : (
        <img
            src={src}
            alt=""
            loading="lazy"
            className={cn(
                'size-10 shrink-0 rounded-md object-cover',
                className,
            )}
        />
    );
}
