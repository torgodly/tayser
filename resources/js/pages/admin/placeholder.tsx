import type { ReactNode } from 'react';

import {
    PlaceholderScreen,
    type PlaceholderProps,
} from '@/features/portal/placeholder-screen';
import { AdminLayout } from '@/layouts/admin-layout';
import { itemIcon } from '@/layouts/shell/shell-icons';
import admin from '@/routes/admin';

export default function Placeholder({ page }: PlaceholderProps) {
    return (
        <PlaceholderScreen
            portal="admin"
            page={page}
            icon={itemIcon('admin', page)}
            homeUrl={admin.dashboard.url()}
        />
    );
}

Placeholder.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
