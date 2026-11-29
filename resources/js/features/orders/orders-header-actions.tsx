import { PrinterIcon, Share08Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import type { UrlQuery } from '@/hooks/use-url-query';
import merchant from '@/routes/merchant';

/**
 * The MW-3.0 header actions (4147:60898), outline with the icon after the label: «إعدادات القبول» (MW-11.3, for those
 * who manage the branches) and «تصدير» (an Excel file of the list as filtered now).
 */
export function OrdersHeaderActions({
    canConfigure,
    query,
}: {
    canConfigure: boolean;
    query: UrlQuery;
}) {
    const { t } = useTranslation('orders');
    const exported = Object.fromEntries(
        Object.entries(query).filter(
            (entry): entry is [string, string] =>
                entry[1] !== undefined && entry[0] !== 'page',
        ),
    );

    return (
        <div className="flex flex-wrap items-center gap-2">
            {canConfigure && (
                <Link
                    href={merchant.settings.acceptance.url()}
                    className={buttonVariants({ variant: 'outline' })}
                >
                    {t('actions.acceptance')}
                    <Icon icon={PrinterIcon} />
                </Link>
            )}
            <a
                href={merchant.orders.export.url({ query: exported })}
                download
                className={buttonVariants({ variant: 'outline' })}
            >
                {t('actions.export')}
                <Icon icon={Share08Icon} />
            </a>
        </div>
    );
}
