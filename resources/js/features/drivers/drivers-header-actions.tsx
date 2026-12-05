import { PrinterIcon, Share08Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button, buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import type { UrlQuery } from '@/hooks/use-url-query';
import merchant from '@/routes/merchant';

/**
 * The registry's header actions (4158:67962, in reading order), outline with the icon after the label: «إضافة سائق»
 * (Figma's printer glyph, as on the board) then «تصدير» (the registry as filtered now, an Excel sheet).
 */
export function DriversHeaderActions({
    query,
    onAdd,
}: {
    query: UrlQuery;
    onAdd: () => void;
}) {
    const { t } = useTranslation('drivers');
    const exported = Object.fromEntries(
        Object.entries(query).filter(
            (entry): entry is [string, string] =>
                entry[1] !== undefined && entry[0] !== 'page',
        ),
    );

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Button variant="outline" onClick={onAdd}>
                {t('actions.add')}
                <Icon icon={PrinterIcon} />
            </Button>
            <a
                href={merchant.delivery.drivers.export.url({ query: exported })}
                download
                className={buttonVariants({ variant: 'outline' })}
            >
                {t('actions.export')}
                <Icon icon={Share08Icon} />
            </a>
        </div>
    );
}
