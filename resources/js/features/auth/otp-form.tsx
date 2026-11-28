import { Form } from '@inertiajs/react';
import type { RouteFormDefinition } from '@/wayfinder';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { SubmitButton } from '@/features/auth/submit-button';
import { useCountdown } from '@/hooks/use-countdown';

type OtpFormProps = {
    verify: RouteFormDefinition<'post'>;
    resend: RouteFormDefinition<'post'>;
    resendIn: number;
    submitLabel: string;
};

/** A 6-digit SMS code with a resend button that unlocks after the server's countdown. */
export function OtpForm({
    verify,
    resend,
    resendIn,
    submitLabel,
}: OtpFormProps) {
    const { t } = useTranslation('auth');
    const secondsLeft = useCountdown(resendIn);

    return (
        <div className="flex flex-col gap-4">
            <Form {...verify} resetOnError className="flex flex-col gap-6">
                {({ errors, processing }) => (
                    <>
                        <Field data-invalid={errors.code !== undefined}>
                            <FieldLabel htmlFor="code">
                                {t('fields.code')}
                            </FieldLabel>
                            <Input
                                id="code"
                                name="code"
                                dir="ltr"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                pattern="[0-9]{6}"
                                maxLength={6}
                                required
                                aria-invalid={errors.code !== undefined}
                            />
                            {errors.code !== undefined && (
                                <FieldError>{errors.code}</FieldError>
                            )}
                        </Field>
                        <SubmitButton processing={processing}>
                            {submitLabel}
                        </SubmitButton>
                    </>
                )}
            </Form>
            <Form {...resend} className="flex flex-col gap-1">
                {({ processing }) => (
                    <>
                        <Button
                            type="submit"
                            variant="link"
                            disabled={processing || secondsLeft > 0}
                        >
                            {t('verify.resend')}
                        </Button>
                        {secondsLeft > 0 && (
                            <p
                                role="timer"
                                className="text-sm text-muted-foreground"
                            >
                                {t('verify.resend_in', {
                                    seconds: secondsLeft,
                                })}
                            </p>
                        )}
                    </>
                )}
            </Form>
        </div>
    );
}
