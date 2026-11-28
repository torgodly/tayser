import { useTranslation } from 'react-i18next';

import { AuthScreen } from '@/features/auth/auth-screen';
import { ForgotPasswordForm } from '@/features/auth/forgot-password-form';
import type { PortalRoutes } from '@/features/auth/portal-routes';

/** Password reset step 1: the phone number. */
export function ForgotPasswordScreen({ routes }: { routes: PortalRoutes }) {
    const { t } = useTranslation('auth');

    return (
        <AuthScreen
            title={t('forgot.title')}
            description={t('forgot.description')}
        >
            <ForgotPasswordForm routes={routes} />
        </AuthScreen>
    );
}
