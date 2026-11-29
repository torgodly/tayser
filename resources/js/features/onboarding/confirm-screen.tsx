import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { CheckOption } from '@/components/check-option';
import { OtpCodeField } from '@/components/otp-code-field';
import { Button } from '@/components/ui/button';
import { FormMessage } from '@/components/form-message';
import { ConsentHint } from '@/features/onboarding/consent-hint';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import type { Application } from '@/features/onboarding/types';
import { useFlashToast } from '@/hooks/use-flash-toast';
import merchant from '@/routes/merchant';
import { focusFirstError } from '@/lib/focus-first-error';

/** The consents in the drawn order; «إقرار صحة البيانات» is confirmed here and by the code itself. */
const ORDER = ['terms', 'account_verification', 'data_processing'] as const;

type ConfirmScreenProps = {
    application: Application;
    consents: string[];
    resendIn: number;
};

/**
 * MW-0.4 step 8.2 «الموافقات والتأكيد» (4107:16966): the independent consents (gap 14), then the SMS code that confirms
 * and submits the application; no signature, no contract upload.
 */
export function ConfirmScreen({
    application,
    consents,
    resendIn,
}: ConfirmScreenProps) {
    const { t } = useTranslation('onboarding');
    const [checked, setChecked] = useState<string[]>([]);
    const required = [
        ...ORDER.filter((consent) => consents.includes(consent)),
        'accuracy',
    ];
    const toggle = (key: string) => (on: boolean) =>
        setChecked(
            on ? [...checked, key] : checked.filter((item) => item !== key),
        );

    useFlashToast({ code_resent: t('toasts.code_resent') });

    return (
        <OnboardingFrame title={t('confirm.title')} current={8}>
            <h1 className="text-2xl font-bold text-foreground">
                {t('confirm.title')}
            </h1>
            <Form
                onError={() => focusFirstError()}
                noValidate
                {...merchant.application.submit.form()}
                resetOnError={['code']}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <fieldset className="flex w-full flex-col gap-3.5">
                            <legend className="sr-only">
                                {t('confirm.title')}
                            </legend>
                            {required.map((key) => (
                                <CheckOption
                                    key={key}
                                    name={
                                        key === 'accuracy'
                                            ? 'accuracy'
                                            : 'consents[]'
                                    }
                                    value={key}
                                    label={t(`confirm.consents.${key}`)}
                                    description={
                                        <ConsentHint
                                            consent={key}
                                            text={t(
                                                `confirm.consents.${key}_hint`,
                                            )}
                                        />
                                    }
                                    checked={checked.includes(key)}
                                    onCheckedChange={toggle(key)}
                                />
                            ))}
                        </fieldset>
                        {(errors.consents ?? errors.onboarding) !==
                            undefined && (
                            <FormMessage>
                                {errors.consents ?? errors.onboarding}
                            </FormMessage>
                        )}
                        <p className="w-full text-sm font-bold text-foreground">
                            {t('confirm.code_label', {
                                phone: application.owner_phone_masked,
                            })}
                        </p>
                        <OtpCodeField
                            target={application.owner_phone_masked}
                            resendIn={resendIn}
                            resend={merchant.application.confirm.resend()}
                            error={errors.code}
                            autoFocus={false}
                        />
                        <Button
                            type="submit"
                            size="lg"
                            className="w-full"
                            loading={processing}
                            disabled={checked.length < required.length}
                        >
                            {t('confirm.submit')}
                        </Button>
                    </>
                )}
            </Form>
        </OnboardingFrame>
    );
}
