import { useTranslation } from 'react-i18next';

import { Avatar, AvatarFallback } from '@/components/ui/avatar';

import type { SaleRow } from './types';

/**
 * The sales list's customer cell (4103:43885): the 32 px avatar, the abbreviated name over the masked phone; before
 * anyone is linked Figma's placeholder avatar («س») and «—» over «لم يُمسح الرمز» (or the number typed, masked).
 */
export function SaleCustomerCell({
    customer,
}: {
    customer: SaleRow['customer'];
}) {
    const { t } = useTranslation('sales');

    return (
        <span className="flex items-center gap-2.5">
            <Avatar size="sm">
                <AvatarFallback>
                    {customer?.name?.slice(0, 1) ??
                        t('table.avatar_placeholder')}
                </AvatarFallback>
            </Avatar>
            <span className="flex flex-col items-start">
                <span className="font-medium">
                    {customer?.name ?? t('table.no_customer')}
                </span>
                <bdi
                    dir={customer === null ? undefined : 'ltr'}
                    className="text-xs text-muted-foreground"
                >
                    {customer?.phone ?? t('table.not_scanned')}
                </bdi>
            </span>
        </span>
    );
}
