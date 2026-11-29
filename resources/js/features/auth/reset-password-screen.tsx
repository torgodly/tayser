import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { AuthHeading } from '@/components/auth-heading';
import { AuthFrame } from '@/features/auth/auth-frame';
import { NewPasswordFields } from '@/features/auth/new-password-fields';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import { SubmitButton } from '@/features/auth/submit-button';
import type { PortalKey } from '@/types/portal';
import { focusFirstError } from '@/lib/focus-first-error';

/** Password reset step 3 (MW-0.2 / B-0.2 / A-0.2 «كلمة مرور جديدة»); other sessions are signed out. */
export function ResetPasswordScreen({
    portal,
    routes,
}: {
    portal: PortalKey;
    routes: PortalRoutes;
}) {
    const { t } = useTranslation('auth');

    return (
        <AuthFrame portal={portal} title={t('reset.title')} width="wide">
            <AuthHeading
                title={t('reset.title')}
                description={t(`reset.description.${portal}`)}
            />
            <Form
                onError={() => focusFirstError()}
                noValidate
                {...routes.password.update.form()}
                resetOnError
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <NewPasswordFields
                            passwordLabel={t('reset.password')}
                            confirmationLabel={t('reset.confirmation')}
                            error={errors.password}
                        />
                        <SubmitButton processing={processing}>
                            {t('reset.submit')}
                        </SubmitButton>
                    </>
                )}
            </Form>
        </AuthFrame>
    );
}
