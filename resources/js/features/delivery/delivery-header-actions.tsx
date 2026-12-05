import { PrinterIcon, Share08Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import type { UrlQuery } from '@/hooks/use-url-query';
import merchant from '@/routes/merchant';

/**
 * The board's own header actions (4158:66980, in reading order), outline with the icon after the label: «السائقون»
 * (the registry; owner and branch manager; Figma's printer glyph, as on MW-3.0) then «تصدير» (the board as filtered
 * now, an Excel sheet).
 */
export function DeliveryHeaderActions({
    canManageDrivers,
    query,
}: {
    canManageDrivers: boolean;
    query: UrlQuery;
}) {
    const { t } = useTranslation('delivery');
    const exportQuery = Object.fromEntries(
        Object.entries(query).filter(
            (entry): entry is [string, string] =>
                entry[1] !== undefined && entry[0] !== 'page',
        ),
    );

    return (
        <div className="flex flex-wrap items-center gap-2">
            {canManageDrivers && (
                <Link
                    href={merchant.delivery.drivers.url()}
                    className={buttonVariants({ variant: 'outline' })}
                >
                    {t('actions.drivers')}
                    <Icon icon={PrinterIcon} />
                </Link>
            )}
            <a
                href={merchant.delivery.export.url({ query: exportQuery })}
                download
                className={buttonVariants({ variant: 'outline' })}
            >
                {t('actions.export')}
                <Icon icon={Share08Icon} />
            </a>
        </div>
    );
}
