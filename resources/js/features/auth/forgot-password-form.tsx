import { Form, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { FieldGroup } from '@/components/ui/field';
import { PhoneField } from '@/features/auth/phone-field';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import { SubmitButton } from '@/features/auth/submit-button';

/** Asks for the registered phone number to text a reset code to. */
export function ForgotPasswordForm({ routes }: { routes: PortalRoutes }) {
    const { t } = useTranslation('auth');

    return (
        <Form
            {...routes.password.request.store.form()}
            className="flex flex-col gap-6"
        >
            {({ errors, processing }) => (
                <>
                    <FieldGroup>
                        <PhoneField error={errors.phone ?? errors.code} />
                    </FieldGroup>
                    <SubmitButton processing={processing}>
                        {t('forgot.submit')}
                    </SubmitButton>
                    <Link
                        href={routes.login()}
                        className="text-sm text-primary underline-offset-4 hover:underline"
                    >
                        {t('forgot.back')}
                    </Link>
                </>
            )}
        </Form>
    );
}
