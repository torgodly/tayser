import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { OtpCodeField } from '@/components/otp-code-field';
import { SubmitButton } from '@/features/auth/submit-button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { focusFirstError } from '@/lib/focus-first-error';
import type { RouteDefinition, RouteFormDefinition } from '@/wayfinder';

export type CodeStepProps = {
    phone: string;
    resend_in: number;
};

type CodeStepFormProps = CodeStepProps & {
    verify: RouteFormDefinition<'post'>;
    resend: RouteDefinition<'post'>;
    submitLabel: string;
};

/**
 * A code step of sign-in or password reset (MW-0.1 «جهاز جديد · رمز التأكيد», MW-0.2 «الرمز»): the 6-digit code with
 * its resend countdown and the Primary lg confirm button.
 */
export function CodeStepForm({
    phone,
    resend_in,
    verify,
    resend,
    submitLabel,
}: CodeStepFormProps) {
    const { t } = useTranslation('auth');

    useFlashToast({ code_resent: t('status.code_resent') });

    return (
        <Form
            {...verify}
            resetOnError
            onError={() => focusFirstError()}
            noValidate
            className="flex w-full flex-col gap-4"
        >
            {({ errors, processing }) => (
                <>
                    <OtpCodeField
                        target={phone}
                        resendIn={resend_in}
                        resend={resend}
                        error={errors.code}
                    />
                    <SubmitButton processing={processing}>
                        {submitLabel}
                    </SubmitButton>
                </>
            )}
        </Form>
    );
}
