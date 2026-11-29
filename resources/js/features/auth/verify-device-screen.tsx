import { useTranslation } from 'react-i18next';

import { AuthHeading } from '@/components/auth-heading';
import { AuthFrame } from '@/features/auth/auth-frame';
import {
    CodeStepForm,
    type CodeStepProps,
} from '@/features/auth/code-step-form';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import type { PortalKey } from '@/types/portal';

/** Sign-in step 2 on a new browser (MW-0.1 / B-0.1 / A-0.1 «جهاز جديد · رمز التأكيد»): the SMS code. */
export function VerifyDeviceScreen({
    portal,
    routes,
    ...code
}: CodeStepProps & { portal: PortalKey; routes: PortalRoutes }) {
    const { t } = useTranslation('auth');

    return (
        <AuthFrame portal={portal} title={t('verify.title')} width="wide">
            <AuthHeading
                title={t('verify.title')}
                description={t(`verify.description.${portal}`)}
            />
            <CodeStepForm
                {...code}
                verify={routes.login.verify.store.form()}
                resend={routes.login.verify.resend()}
                submitLabel={t('verify.submit')}
            />
        </AuthFrame>
    );
}
