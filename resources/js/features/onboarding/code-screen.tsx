import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { AuthHeading } from '@/components/auth-heading';
import { OtpCodeField } from '@/components/otp-code-field';
import { Button } from '@/components/ui/button';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import { useFlashToast } from '@/hooks/use-flash-toast';
import merchant from '@/routes/merchant';
import { focusFirstError } from '@/lib/focus-first-error';

/**
 * MW-0.4 step 0.2 «رمز التأكيد» (4258:151465): 6 digits, valid 5 minutes, resend after 45 s («لم يصل الرمز»
 * 4128:41182); a wrong or expired code says so (4128:41136) and after 3 tries a new code is needed.
 */
export function CodeScreen({
    phone,
    resendIn,
}: {
    phone: string;
    resendIn: number;
}) {
    const { t } = useTranslation('onboarding');

    useFlashToast({ code_resent: t('toasts.code_resent') });

    return (
        <OnboardingFrame title={t('code.title')}>
            <AuthHeading
                title={t('code.title')}
                description={t('code.description', { phone })}
            />
            <Form
                onError={() => focusFirstError()}
                noValidate
                {...merchant.apply.code.verify.form()}
                resetOnError
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <OtpCodeField
                            target={phone}
                            resendIn={resendIn}
                            resend={merchant.apply.code.resend()}
                            error={errors.code}
                        />
                        <Button
                            type="submit"
                            size="lg"
                            className="w-full"
                            loading={processing}
                        >
                            {t('code.submit')}
                        </Button>
                    </>
                )}
            </Form>
        </OnboardingFrame>
    );
}
