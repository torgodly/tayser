import type { ReactNode } from 'react';

import { HandoverDialog } from '@/features/handover/handover-dialog';
import { PortalHeaderExtras } from '@/layouts/portal-header-extras';
import { PortalLayout } from '@/layouts/portal-layout';
import merchant from '@/routes/merchant';

/** The merchant portal's persistent shell; every page adds "تحتاج إجراء" and «سلّم برمز الاستلام» to its header. */
export function MerchantLayout({ children }: { children: ReactNode }) {
    return (
        <PortalLayout
            portal="merchant"
            homeUrl={merchant.dashboard.url()}
            logoutUrl={merchant.logout.url()}
            keepAliveUrl={merchant.session.keepAlive.url()}
            extras={
                <PortalHeaderExtras
                    needsActionItem="orders"
                    needsActionQuery={{ status: 'new' }}
                    handoverItem="delivery"
                    handover={<HandoverDialog />}
                />
            }
        >
            {children}
        </PortalLayout>
    );
}
