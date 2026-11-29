import type { ReactNode } from 'react';

import {
    PlaceholderScreen,
    type PlaceholderProps,
} from '@/features/portal/placeholder-screen';
import { MerchantLayout } from '@/layouts/merchant-layout';
import { itemIcon } from '@/layouts/shell/shell-icons';
import merchant from '@/routes/merchant';

export default function Placeholder({ page }: PlaceholderProps) {
    return (
        <PlaceholderScreen
            portal="merchant"
            page={page}
            icon={itemIcon('merchant', page)}
            homeUrl={merchant.dashboard.url()}
        />
    );
}

Placeholder.layout = (page: ReactNode) => (
    <MerchantLayout>{page}</MerchantLayout>
);
