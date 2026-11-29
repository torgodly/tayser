import type { ReactNode } from 'react';

import {
    DashboardScreen,
    type DashboardProps,
} from '@/features/portal/dashboard-screen';
import { AdminLayout } from '@/layouts/admin-layout';

export default function Dashboard(props: DashboardProps) {
    return <DashboardScreen {...props} />;
}

Dashboard.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
