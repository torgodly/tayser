import { SmartPhone01Icon } from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';

import { Icon, type IconProps } from '@/components/ui/icon';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';

type ProductCardProps = {
    name: string;
    /** «جوالات · أسود · سعرك 3,750.00 د.ل» (Body/SM/Regular, Text/Tertiary). */
    meta: ReactNode;
    /** The price the customer pays, integer dirham (Number/MD). */
    amount: number;
    locale: string;
    /** The Brand-Subtle pill under the price («الكمية 1 · فرع قرجي»). */
    tag: ReactNode;
    image: string | null;
    /** Drawn when there is no photo. */
    fallbackIcon?: IconProps['icon'];
    /** A line the store did not accept (60 % opacity). */
    muted?: boolean;
};

/**
 * Product Card · Compact (334:163) as the side panels draw it (MW-3.1 4148:54395, MW-4.1 4159:61832): Surface, 1 px
 * Border/Default, radius 16, px12 py10, gap12; the name, the meta line, the price and the pill, then the 96 px photo
 * (or a placeholder glyph) at the inline end.
 */
export function ProductCard({
    name,
    meta,
    amount,
    locale,
    tag,
    image,
    fallbackIcon = SmartPhone01Icon,
    muted = false,
}: ProductCardProps) {
    return (
        <article
            className={cn(
                'flex items-center gap-3 rounded-xl border border-border bg-surface px-3 py-2.5',
                muted && 'opacity-60',
            )}
        >
            <div className="flex min-w-0 flex-1 flex-col items-start gap-1">
                <h3 className="text-sm font-medium text-foreground">{name}</h3>
                <p className="text-xs text-muted-foreground">{meta}</p>
                <bdi className="text-base font-medium text-foreground tabular-nums">
                    {formatMoney(amount, locale)}
                </bdi>
                <span className="rounded-full bg-brand-subtle px-2 py-0.5 text-xs font-bold text-brand-subtle-foreground">
                    {tag}
                </span>
            </div>
            <span className="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface">
                {image === null ? (
                    <Icon
                        icon={fallbackIcon}
                        size="lg"
                        className="text-icon-secondary"
                    />
                ) : (
                    <img
                        src={image}
                        alt=""
                        className="size-full object-contain"
                    />
                )}
            </span>
        </article>
    );
}
