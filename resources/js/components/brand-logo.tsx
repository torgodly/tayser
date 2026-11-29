import inkMask from '../../images/brand/logo-ink.png';
import markMask from '../../images/brand/logo-mark.png';

import { cn } from '@/lib/utils';

type BrandLogoProps = {
    label: string;
    className?: string;
};

/**
 * Logo/Horizontal/Color (15:6), 79 × 28: the wordmark in Text/Primary and the arrow mark in Icon/Brand. Both layers are
 * alpha masks exported from the Figma render, coloured by tokens so the logo follows dark mode.
 */
export function BrandLogo({ label, className }: BrandLogoProps) {
    return (
        <span
            role="img"
            aria-label={label}
            className={cn(
                'relative inline-block h-7 w-[79.4px] shrink-0',
                className,
            )}
        >
            <span
                aria-hidden="true"
                className="absolute inset-0 bg-foreground mask-contain mask-no-repeat"
                style={{ maskImage: `url(${inkMask})` }}
            />
            <span
                aria-hidden="true"
                className="absolute inset-0 bg-icon-brand mask-contain mask-no-repeat"
                style={{ maskImage: `url(${markMask})` }}
            />
        </span>
    );
}
