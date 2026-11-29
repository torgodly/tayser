import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { PageErrorBoundary } from '@/components/page-error-boundary';
import { PageHeaderExtrasContext } from '@/components/page-header';
import { useIdleSignOut } from '@/hooks/use-idle-sign-out';
import { AppShell } from '@/layouts/shell/app-shell';
import { IdleWarningDialog } from '@/layouts/shell/idle-warning-dialog';
import { PageChangeAnnouncer } from '@/layouts/shell/page-change-announcer';
import { PageHelpContext, type PageHelp } from '@/layouts/shell/page-help';
import type { ShellExtras } from '@/layouts/shell/shell-context';
import type { PortalKey } from '@/types';

type PortalLayoutProps = {
    portal: PortalKey;
    homeUrl: string;
    logoutUrl: string;
    keepAliveUrl: string;
    /** Header actions every page of the portal shows (bank and admin: needs action). */
    extras?: ReactNode;
    /** The portal's create menu and context switcher in the shell (merchant: sale, handover, branch). */
    shellExtras?: Omit<ShellExtras, 'pageHelp'>;
    /** Shown over every page of the portal (merchant: the offline window). */
    overlays?: ReactNode;
    children: ReactNode;
};

/**
 * The signed-in shell of a portal, persistent across visits: the AppShell built from the shared `shell` props (server
 * navigation, context) and the deferred `shell_counts`, the idle timer with its two-minute warning, and the focus move
 * and announcement after each page change. A render error in the page shows an error panel inside the shell.
 */
export function PortalLayout({
    portal,
    homeUrl,
    logoutUrl,
    keepAliveUrl,
    extras = null,
    shellExtras = {},
    overlays = null,
    children,
}: PortalLayoutProps) {
    const [pageHelp, setPageHelp] = useState<PageHelp | null>(null);
    const page = usePage();
    const { auth, shell, shell_counts: counts, portal: info } = page.props;
    const idle = useIdleSignOut(
        info?.idle_timeout_minutes ?? null,
        keepAliveUrl,
    );

    if (shell === null || auth.user === null) {
        return (
            <PageErrorBoundary resetKey={page.url}>
                {children}
            </PageErrorBoundary>
        );
    }

    return (
        <>
            <AppShell
                portal={portal}
                shell={shell}
                counts={counts ?? null}
                user={auth.user}
                homeUrl={homeUrl}
                logoutUrl={logoutUrl}
                {...shellExtras}
                pageHelp={pageHelp?.open ?? null}
            >
                <PageHeaderExtrasContext value={extras}>
                    <PageHelpContext value={setPageHelp}>
                        <PageErrorBoundary resetKey={page.url}>
                            {children}
                        </PageErrorBoundary>
                    </PageHelpContext>
                </PageHeaderExtrasContext>
            </AppShell>
            {overlays}
            <PageChangeAnnouncer />
            <IdleWarningDialog
                endsAt={idle.endsAt}
                onStayActive={idle.stayActive}
                onSignOut={() => router.post(logoutUrl)}
            />
        </>
    );
}
