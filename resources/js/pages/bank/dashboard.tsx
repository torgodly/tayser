import type { ReactNode } from 'react';

import {
    DashboardScreen,
    type DashboardProps,
} from '@/features/portal/dashboard-screen';
import { BankLayout } from '@/layouts/bank-layout';

export default function Dashboard(props: DashboardProps) {
    return <DashboardScreen {...props} />;
}

Dashboard.layout = (page: ReactNode) => <BankLayout>{page}</BankLayout>;
