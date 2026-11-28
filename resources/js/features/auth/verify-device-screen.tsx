import { useTranslation } from 'react-i18next';

import { AuthScreen } from '@/features/auth/auth-screen';
import { OtpForm } from '@/features/auth/otp-form';
import type { PortalRoutes } from '@/features/auth/portal-routes';

export type CodeStepProps = {
    phone: string;
    resend_in: number;
};

/** Sign-in step 2 on a new browser: the SMS code. */
export function VerifyDeviceScreen({
    routes,
    phone,
    resend_in,
}: CodeStepProps & { routes: PortalRoutes }) {
    const { t } = useTranslation('auth');

    return (
        <AuthScreen
            title={t('verify.title')}
            description={t('verify.description', { phone })}
        >
            <OtpForm
                verify={routes.login.verify.store.form()}
                resend={routes.login.verify.resend.form()}
                resendIn={resend_in}
                submitLabel={t('verify.submit')}
            />
        </AuthScreen>
    );
}
