import { useTranslation } from 'react-i18next';

import { AuthHeading } from '@/components/auth-heading';
import { AuthFrame } from '@/features/auth/auth-frame';
import {
    CodeStepForm,
    type CodeStepProps,
} from '@/features/auth/code-step-form';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import type { PortalKey } from '@/types/portal';

/** Password reset step 2 (MW-0.2 / B-0.2 / A-0.2 «نسيت كلمة المرور · الرمز»): the SMS code. */
export function ResetCodeScreen({
    portal,
    routes,
    ...code
}: CodeStepProps & { portal: PortalKey; routes: PortalRoutes }) {
    const { t } = useTranslation('auth');

    return (
        <AuthFrame portal={portal} title={t('reset_code.title')} width="wide">
            <AuthHeading
                title={t('reset_code.title')}
                description={t(`reset_code.description.${portal}`)}
            />
            <CodeStepForm
                {...code}
                verify={routes.password.code.verify.form()}
                resend={routes.password.code.resend()}
                submitLabel={t('reset_code.submit')}
            />
        </AuthFrame>
    );
}
