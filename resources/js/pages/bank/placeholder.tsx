import type { ReactNode } from 'react';

import {
    PlaceholderScreen,
    type PlaceholderProps,
} from '@/features/portal/placeholder-screen';
import { BankLayout } from '@/layouts/bank-layout';
import { itemIcon } from '@/layouts/shell/shell-icons';
import bank from '@/routes/bank';

export default function Placeholder({ page }: PlaceholderProps) {
    return (
        <PlaceholderScreen
            portal="bank"
            page={page}
            icon={itemIcon('bank', page)}
            homeUrl={bank.dashboard.url()}
        />
    );
}

Placeholder.layout = (page: ReactNode) => <BankLayout>{page}</BankLayout>;
