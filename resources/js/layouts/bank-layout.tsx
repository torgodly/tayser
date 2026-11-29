import type { ReactNode } from 'react';

import { PortalHeaderExtras } from '@/layouts/portal-header-extras';
import { PortalLayout } from '@/layouts/portal-layout';
import bank from '@/routes/bank';

/** The bank portal's persistent shell; the header counter opens «مهامي» (bank-web.md B-1.1). */
export function BankLayout({ children }: { children: ReactNode }) {
    return (
        <PortalLayout
            portal="bank"
            homeUrl={bank.dashboard.url()}
            logoutUrl={bank.logout.url()}
            keepAliveUrl={bank.session.keepAlive.url()}
            extras={<PortalHeaderExtras needsActionItem="tasks" />}
        >
            {children}
        </PortalLayout>
    );
}
