import { File01Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import merchant from '@/routes/merchant';

import type { MerchantHomeProps } from './types';

/**
 * The home header's only action (MW-1.0 4103:40202): «تقرير الشهر» for staff who see money; the seller (4113:24957)
 * gets «بيع جديد» with the same document glyph. The global actions live in the shell.
 */
export function HomeHeaderAction({ can }: { can: MerchantHomeProps['can'] }) {
    const { t } = useTranslation('home');

    if (!can.financials && !can.sell) {
        return null;
    }

    return (
        <Link
            href={
                can.financials
                    ? merchant.reports.url()
                    : merchant.sales.new.url()
            }
            className={buttonVariants({ variant: 'outline' })}
        >
            <Icon icon={File01Icon} />
            {t(can.financials ? 'month_report' : 'new_sale')}
        </Link>
    );
}
