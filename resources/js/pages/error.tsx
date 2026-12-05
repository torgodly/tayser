import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { ErrorScreen } from '@/features/errors/error-screen';
import { ErrorLayout } from '@/layouts/error-layout';
import admin from '@/routes/admin';
import bank from '@/routes/bank';
import merchant from '@/routes/merchant';
import { home } from '@/routes';

const dashboards = {
    merchant: () => merchant.dashboard.url(),
    bank: () => bank.dashboard.url(),
    admin: () => admin.dashboard.url(),
} as const;

/** The app's error page (App\Exceptions\RenderErrorPage): the status only, in the visitor's portal shell or the public frame. */
export default function ErrorPage({ status }: { status: number }) {
    const { portal, shell, auth } = usePage().props;
    const inShell = portal !== null && shell !== null && auth.user !== null;

    return (
        <ErrorScreen
            status={status}
            inShell={inShell}
            homeUrl={
                inShell && portal !== null
                    ? dashboards[portal.key]()
                    : home.url()
            }
        />
    );
}

ErrorPage.layout = (page: ReactNode) => <ErrorLayout>{page}</ErrorLayout>;
