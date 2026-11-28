import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { AuthCard } from '@/components/auth-card';
import { StatusMessage } from '@/features/auth/status-message';

type AuthScreenProps = {
    title: string;
    description?: string;
    children: ReactNode;
};

/** One sign-in step: page title, the portal's name, the flashed status, then the step's form. */
export function AuthScreen({ title, description, children }: AuthScreenProps) {
    const { t } = useTranslation('auth');
    const { portal } = usePage().props;

    return (
        <>
            <Head title={title} />
            <AuthCard
                eyebrow={
                    portal === null ? undefined : t(`portals.${portal.key}`)
                }
                title={title}
                description={description}
            >
                <StatusMessage />
                {children}
            </AuthCard>
        </>
    );
}
