import { PrinterIcon, Share08Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';

/**
 * The page's own header actions (4176:79945 and 4176:81920, in reading order), outline with the icon after the label:
 * the other page of «الأقساط» (Figma's printer glyph, as on MW-3.0 and MW-4.0) then «تصدير» (an Excel sheet of what
 * the page shows).
 */
export function HeaderActions({
    link,
    exportHref,
}: {
    link: { href: string; label: string } | null;
    exportHref: string;
}) {
    const { t } = useTranslation('installments');

    return (
        <div className="flex flex-wrap items-center gap-2">
            {link !== null && (
                <Link
                    href={link.href}
                    className={buttonVariants({ variant: 'outline' })}
                >
                    {link.label}
                    <Icon icon={PrinterIcon} />
                </Link>
            )}
            <a
                href={exportHref}
                download
                className={buttonVariants({ variant: 'outline' })}
            >
                {t('actions.export')}
                <Icon icon={Share08Icon} />
            </a>
        </div>
    );
}
