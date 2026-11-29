import { Form, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { PasswordInputField } from '@/components/password-input-field';
import { PhoneInputField } from '@/components/phone-input-field';
import { buttonVariants } from '@/components/ui/button';
import type { PortalRoutes } from '@/features/auth/portal-routes';
import { SubmitButton } from '@/features/auth/submit-button';
import { focusFirstError } from '@/lib/focus-first-error';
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
 * Text/Danger: wrong password with the attempts left), «نسيت كلمة المرور؟» at the inline end, the Primary lg button
 * and the portal's joining hint. The drawn «تذكّرني» is left out on purpose: a longer session would defeat the portal
 * idle timeout (ADR 0003 §4 note); the trusted browser already skips the SMS code.
 */
export function LoginForm({ portal, routes, applyUrl }: LoginFormProps) {
    const { t } = useTranslation('auth');

    return (
        <Form
            {...routes.login.store.form()}
            resetOnError={['password']}
            onError={() => focusFirstError()}
            noValidate
            className="flex w-full flex-col gap-4"
        >
            {({ errors, processing }) => (
                <>
                    <PhoneInputField
                        label={t('fields.phone')}
                        invalid={
                            errors.phone !== undefined &&
                            errors.password !== undefined
                        }
                    />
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
                    <div className="flex h-8 w-full items-center justify-end">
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
