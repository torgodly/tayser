import type { ReactNode } from 'react';

import { SalesScreen } from '@/features/sales/sales-screen';
import type { SalesPageProps } from '@/features/sales/types';
import { MerchantLayout } from '@/layouts/merchant-layout';

export default function Sales(props: SalesPageProps) {
    return <SalesScreen {...props} />;
}

Sales.layout = (page: ReactNode) => <MerchantLayout>{page}</MerchantLayout>;
