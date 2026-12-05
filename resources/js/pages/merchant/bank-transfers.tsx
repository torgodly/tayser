import type { ReactNode } from 'react';

import { TransfersScreen } from '@/features/installments/transfers-screen';
import type { BankTransfersPageProps } from '@/features/installments/types';
import { MerchantLayout } from '@/layouts/merchant-layout';

/** «تحويلات المصرف» (MW-6.3), under «الأقساط». */
export default function BankTransfers(props: BankTransfersPageProps) {
    return <TransfersScreen page={props} />;
}

BankTransfers.layout = (page: ReactNode) => (
    <MerchantLayout>{page}</MerchantLayout>
);
