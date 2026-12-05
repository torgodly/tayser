import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { BrandLogo } from '@/components/brand-logo';
import { AdminLayout } from '@/layouts/admin-layout';
import { BankLayout } from '@/layouts/bank-layout';
import { MerchantLayout } from '@/layouts/merchant-layout';

const portalLayouts = {
    merchant: MerchantLayout,
    bank: BankLayout,
    admin: AdminLayout,
} as const;

/**
 * The error page's frame: the signed-in member's own portal shell (the server shares it only to a member of the
 * portal in the address), else the public frame, the shell background with the logo over a centred white card.
 */
export function ErrorLayout({ children }: { children: ReactNode }) {
    const { t } = useTranslation('auth');
    const { portal, shell, auth } = usePage().props;

    if (portal !== null && shell !== null && auth.user !== null) {
        const Layout = portalLayouts[portal.key];

        return <Layout>{children}</Layout>;
    }

    return (
        <main className="flex min-h-dvh flex-col items-center justify-center gap-6 bg-shell p-4 text-foreground">
            <BrandLogo label={t('logo')} className="h-[42.33px] w-30" />
            <div className="w-full max-w-130 rounded-2xl border border-shell-card-border bg-shell-card px-6">
                {children}
            </div>
        </main>
    );
}
