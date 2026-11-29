import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { AuthHeading } from '@/components/auth-heading';
import { PhoneInputField } from '@/components/phone-input-field';
import { AuthFrame } from '@/features/auth/auth-frame';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import { SubmitButton } from '@/features/auth/submit-button';
import type { PortalKey } from '@/types/portal';

/** Password reset step 1 (MW-0.2 / B-0.2 / A-0.2 «رقم الهاتف»): the registered phone number. */
export function ForgotPasswordScreen({
    portal,
    routes,
}: {
    portal: PortalKey;
    routes: PortalRoutes;
}) {
    const { t } = useTranslation('auth');

    return (
        <AuthFrame portal={portal} title={t('forgot.title')}>
            <AuthHeading
                title={t('forgot.title')}
                description={t(`forgot.description.${portal}`)}
            />
            <Form
                {...routes.password.request.store.form()}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <PhoneInputField
                            label={t('fields.phone')}
                            error={errors.phone ?? errors.code}
                        />
                        <SubmitButton processing={processing}>
                            {t('forgot.submit')}
                        </SubmitButton>
                    </>
                )}
            </Form>
        </AuthFrame>
    );
}
