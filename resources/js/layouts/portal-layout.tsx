import { Form, Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import type { RouteFormDefinition } from '@/wayfinder';
import { useIdleSignOut } from '@/hooks/use-idle-sign-out';

type PortalLayoutProps = {
    title: string;
    logout: RouteFormDefinition<'post'>;
    keepAliveUrl: string;
    children: ReactNode;
};

/** The signed-in shell of a portal (Phase 2 replaces it with the Figma shell) with the idle timeout. */
export function PortalLayout({
    title,
    logout,
    keepAliveUrl,
    children,
}: PortalLayoutProps) {
    const { t } = useTranslation('auth');
    const { auth, portal } = usePage().props;
    useIdleSignOut(portal?.idle_timeout_minutes ?? null, keepAliveUrl);

    return (
        <>
            <Head title={title} />
            <div className="flex min-h-screen flex-col bg-background text-foreground">
                <header className="flex items-center justify-between gap-4 border-b p-4">
                    <div className="flex flex-col">
                        {portal !== null && (
                            <span className="text-sm text-muted-foreground">
                                {t(`portals.${portal.key}`)}
                            </span>
                        )}
                        <span className="font-medium">
                            {auth.user?.organization}
                        </span>
                    </div>
                    <Form {...logout}>
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="outline"
                                disabled={processing}
                            >
                                {t('dashboard.logout')}
                            </Button>
                        )}
                    </Form>
                </header>
                <main className="flex flex-1 flex-col gap-4 p-4">
                    {children}
                </main>
                {portal !== null && (
                    <footer className="p-4 text-xs text-muted-foreground">
                        {t('idle.notice', {
                            minutes: portal.idle_timeout_minutes,
                        })}
                    </footer>
                )}
            </div>
        </>
    );
}
