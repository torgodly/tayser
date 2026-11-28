import { Form, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { FieldGroup } from '@/components/ui/field';
import { PasswordField } from '@/features/auth/password-field';
import { PhoneField } from '@/features/auth/phone-field';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import { SubmitButton } from '@/features/auth/submit-button';

/** Phone and password sign-in for one portal. */
export function LoginForm({ routes }: { routes: PortalRoutes }) {
    const { t } = useTranslation('auth');

    return (
        <Form
            {...routes.login.store.form()}
            resetOnError={['password']}
            className="flex flex-col gap-6"
        >
            {({ errors, processing }) => (
                <>
                    <FieldGroup>
                        <PhoneField error={errors.phone} />
                        <PasswordField
                            name="password"
                            autoComplete="current-password"
                            error={errors.password}
                        />
                    </FieldGroup>
                    <SubmitButton processing={processing}>
                        {t('login.submit')}
                    </SubmitButton>
                    <div className="flex flex-col gap-2 text-sm">
                        <Link
                            href={routes.password.request()}
                            className="text-primary underline-offset-4 hover:underline"
                        >
                            {t('login.forgot')}
                        </Link>
                        <p className="text-muted-foreground">
                            {t('login.invite_only')}
                        </p>
                    </div>
                </>
            )}
        </Form>
    );
}
