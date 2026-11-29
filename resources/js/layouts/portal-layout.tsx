import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { PageHeaderExtrasContext } from '@/components/page-header';
import { useIdleSignOut } from '@/hooks/use-idle-sign-out';
import { AppShell } from '@/layouts/shell/app-shell';
import type { PortalKey } from '@/types';

type PortalLayoutProps = {
    portal: PortalKey;
    homeUrl: string;
    logoutUrl: string;
    keepAliveUrl: string;
    /** Header actions every page of the portal shows (merchant: needs action and handover). */
    extras?: ReactNode;
    children: ReactNode;
};

/**
 * The signed-in shell of a portal, persistent across visits: the AppShell built from the shared `shell` props (server
 * navigation, context) and the deferred `shell_counts`, plus the idle sign-out timer.
 */
export function PortalLayout({
    portal,
    homeUrl,
    logoutUrl,
    keepAliveUrl,
    extras = null,
    children,
}: PortalLayoutProps) {
    const { auth, shell, shell_counts: counts, portal: info } = usePage().props;
    useIdleSignOut(info?.idle_timeout_minutes ?? null, keepAliveUrl);

    if (shell === null || auth.user === null) {
        return children;
    }

    return (
        <AppShell
            portal={portal}
            shell={shell}
            counts={counts ?? null}
            user={auth.user}
            homeUrl={homeUrl}
            logoutUrl={logoutUrl}
        >
            <PageHeaderExtrasContext value={extras}>
                {children}
            </PageHeaderExtrasContext>
        </AppShell>
    );
}
