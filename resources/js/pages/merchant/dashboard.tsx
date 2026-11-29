import type { ReactNode } from 'react';

import {
    DashboardScreen,
    type DashboardProps,
} from '@/features/portal/dashboard-screen';
import { MerchantLayout } from '@/layouts/merchant-layout';

export default function Dashboard(props: DashboardProps) {
    return <DashboardScreen {...props} />;
}

Dashboard.layout = (page: ReactNode) => <MerchantLayout>{page}</MerchantLayout>;
