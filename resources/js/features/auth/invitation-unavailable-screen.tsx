import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { AuthScreen } from '@/features/auth/auth-screen';
import type { PortalRoutes } from '@/features/auth/portal-routes';

type InvitationUnavailableScreenProps = {
    routes: PortalRoutes;
    reason: 'expired' | 'accepted';
};

/** The expired or already-used invitation state. */
export function InvitationUnavailableScreen({
    routes,
    reason,
}: InvitationUnavailableScreenProps) {
    const { t } = useTranslation('auth');

    return (
        <AuthScreen
            title={t('invitation.unavailable_title')}
            description={t(`invitation.${reason}`)}
        >
            <Link
                href={routes.login()}
                className="text-sm text-primary underline-offset-4 hover:underline"
            >
                {t('forgot.back')}
            </Link>
        </AuthScreen>
    );
}
