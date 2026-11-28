import { useTranslation } from 'react-i18next';

import { AuthScreen } from '@/features/auth/auth-screen';
import { LoginForm } from '@/features/auth/login-form';
import type { PortalRoutes } from '@/features/auth/portal-routes';

/** Sign-in step 1: phone and password. */
export function LoginScreen({ routes }: { routes: PortalRoutes }) {
    const { t } = useTranslation('auth');

    return (
        <AuthScreen
            title={t('login.title')}
            description={t('login.description')}
        >
            <LoginForm routes={routes} />
        </AuthScreen>
    );
}
