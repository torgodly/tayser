import { useTranslation } from 'react-i18next';

import { AuthScreen } from '@/features/auth/auth-screen';
import { NewPasswordForm } from '@/features/auth/new-password-form';
import type { PortalRoutes } from '@/features/auth/portal-routes';

/** Password reset step 3: the new password. */
export function ResetPasswordScreen({ routes }: { routes: PortalRoutes }) {
    const { t } = useTranslation('auth');

    return (
        <AuthScreen
            title={t('reset.title')}
            description={t('reset.description')}
        >
            <NewPasswordForm
                action={routes.password.update.form()}
                submitLabel={t('reset.submit')}
            />
        </AuthScreen>
    );
}
