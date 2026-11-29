import { Form, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { PasswordInputField } from '@/components/password-input-field';
import { PhoneInputField } from '@/components/phone-input-field';
import { buttonVariants } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldLabel } from '@/components/ui/field';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import { SubmitButton } from '@/features/auth/submit-button';
import { cn } from '@/lib/utils';
import type { PortalKey } from '@/types/portal';

type LoginFormProps = {
    portal: PortalKey;
    routes: PortalRoutes;
    /** The merchant portal links «متجر جديد؟ قدّم طلب انضمام» to the store application. */
    applyUrl?: string;
};

/**
 * MW-0.1 / B-0.1 / A-0.1 «تسجيل الدخول»: phone and password (Input md), the refusal line under them (Body/SM/Medium,
 * Text/Danger: wrong password with the attempts left), «تذكّرني» and «نسيت كلمة المرور؟», the Primary lg button and
 * the portal's joining hint.
 */
export function LoginForm({ portal, routes, applyUrl }: LoginFormProps) {
    const { t } = useTranslation('auth');

    return (
        <Form
            {...routes.login.store.form()}
            resetOnError={['password']}
            className="flex w-full flex-col gap-4"
        >
            {({ errors, processing }) => (
                <>
                    <PhoneInputField label={t('fields.phone')} />
                    <PasswordInputField
                        label={t('fields.password')}
                        name="password"
                        autoComplete="current-password"
                        error={errors.password}
                    />
                    {errors.phone !== undefined && (
                        <p
                            role="alert"
                            className="w-full text-xs font-medium text-destructive-subtle-foreground"
                        >
                            {errors.phone}
                        </p>
                    )}
                    <div className="flex h-8 w-full items-center justify-between gap-2">
                        <Field orientation="horizontal" className="w-auto">
                            <Checkbox id="remember" name="remember" />
                            <FieldLabel htmlFor="remember">
                                {t('login.remember')}
                            </FieldLabel>
                        </Field>
                        <Link
                            href={routes.password.request()}
                            className={cn(
                                buttonVariants({ variant: 'link', size: 'sm' }),
                            )}
                        >
                            {t('login.forgot')}
                        </Link>
                    </div>
                    <SubmitButton processing={processing}>
                        {t('login.submit')}
                    </SubmitButton>
                    {applyUrl === undefined ? (
                        <p className="text-xs text-muted-foreground">
                            {t(`login.footer.${portal}`)}
                        </p>
                    ) : (
                        <Link
                            href={applyUrl}
                            className="text-xs text-muted-foreground underline-offset-4 hover:underline"
                        >
                            {t(`login.footer.${portal}`)}
                        </Link>
                    )}
                </>
            )}
        </Form>
    );
}
