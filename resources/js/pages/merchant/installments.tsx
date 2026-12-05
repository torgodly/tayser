import type { ReactNode } from 'react';

import { InstallmentsScreen } from '@/features/installments/installments-screen';
import type { InstallmentsPageProps } from '@/features/installments/types';
import { MerchantLayout } from '@/layouts/merchant-layout';

/** «الأقساط» (MW-6.0 – 6.2, 6.4). */
export default function Installments(props: InstallmentsPageProps) {
    return <InstallmentsScreen page={props} />;
}

Installments.layout = (page: ReactNode) => (
    <MerchantLayout>{page}</MerchantLayout>
);
