import { useTranslation } from 'react-i18next';

import { AuthScreen } from '@/features/auth/auth-screen';
import { OtpForm } from '@/features/auth/otp-form';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import type { CodeStepProps } from '@/features/auth/verify-device-screen';

/** Password reset step 2: the SMS code. */
export function ResetCodeScreen({
    routes,
    phone,
    resend_in,
}: CodeStepProps & { routes: PortalRoutes }) {
    const { t } = useTranslation('auth');

    return (
        <AuthScreen
            title={t('reset_code.title')}
            description={t('reset_code.description', { phone })}
        >
            <OtpForm
                verify={routes.password.code.verify.form()}
                resend={routes.password.code.resend.form()}
                resendIn={resend_in}
                submitLabel={t('verify.submit')}
            />
        </AuthScreen>
    );
}
