import type { ReactNode } from 'react';

import { PortalHeaderExtras } from '@/layouts/portal-header-extras';
import { PortalLayout } from '@/layouts/portal-layout';
import admin from '@/routes/admin';

/** The Tayser admin console's persistent shell; the header counter opens «المهام» (admin-web.md A-1.1). */
export function AdminLayout({ children }: { children: ReactNode }) {
    return (
        <PortalLayout
            portal="admin"
            homeUrl={admin.dashboard.url()}
            logoutUrl={admin.logout.url()}
            keepAliveUrl={admin.session.keepAlive.url()}
            extras={<PortalHeaderExtras needsActionItem="tasks" />}
        >
            {children}
        </PortalLayout>
    );
}
