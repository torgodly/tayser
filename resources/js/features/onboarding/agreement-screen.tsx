import { Pdf01Icon } from '@hugeicons/core-free-icons';
import { Form, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { CheckOption } from '@/components/check-option';
import { FormMessage } from '@/components/form-message';
import { OtpCodeField } from '@/components/otp-code-field';
import { Button } from '@/components/ui/button';
import {
    AgreementTermsCard,
    type AgreementTerms,
} from '@/features/onboarding/agreement-terms';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import { ReviewCell } from '@/features/onboarding/review-cell';
import { StatusHead } from '@/features/onboarding/status-head';
import type { Application } from '@/features/onboarding/types';
import { focusFirstError } from '@/lib/focus-first-error';
import merchant from '@/routes/merchant';

type AgreementScreenProps = {
    application: Application;
    terms: AgreementTerms;
    agreementRead: boolean;
    codeSent: boolean;
    resendIn: number;
};

/**
 * MW-0.5 «اتفاقية التاجر» (4107:17318): after approval, the basic terms, the agreement itself (a List Cell that opens
 * it in a new tab; no page count, it is a web page), the consent, which stays disabled until the agreement was opened,
 * and «تأكيد بالرمز»; the SMS code activates the store.
 */
export function AgreementScreen({
    application,
    terms,
    agreementRead,
    codeSent,
    resendIn,
}: AgreementScreenProps) {
    const { t } = useTranslation('onboarding');
    const pageErrors = usePage().props.errors;
    const [opened, setOpened] = useState(agreementRead);
    const [agreed, setAgreed] = useState(codeSent);
    const action = codeSent
        ? merchant.application.agreement.accept.form()
        : merchant.application.agreement.code.form();

    return (
        <OnboardingFrame title={t('agreement.title')} variant="approved">
            <div className="flex w-full flex-col gap-3">
                <StatusHead
                    tone="success"
                    tag={t('agreement.tag')}
                    title={t('agreement.title')}
                />
                <AgreementTermsCard terms={terms} />
            </div>
            <ul className="flex w-full flex-col rounded-2xl bg-subtle py-1">
                <ReviewCell
                    icon={Pdf01Icon}
                    title={t('agreement.document')}
                    detail={t('agreement.document_hint')}
                    href={merchant.application.agreement.document()}
                    newTab={{
                        label: t('agreement.open'),
                        onOpen: () => setOpened(true),
                    }}
                />
            </ul>
            <Form
                {...action}
                onError={() => focusFirstError()}
                noValidate
                resetOnError={['code']}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <CheckOption
                            name="agreed"
                            label={t('agreement.consent')}
                            checked={agreed}
                            disabled={!opened}
                            onCheckedChange={setAgreed}
                        />
                        {(errors.agreement ?? pageErrors.agreement) !==
                            undefined && (
                            <FormMessage>
                                {errors.agreement ?? pageErrors.agreement}
                            </FormMessage>
                        )}
                        {codeSent && (
                            <>
                                <p className="w-full text-sm font-bold text-foreground">
                                    {t('agreement.code_title', {
                                        phone: application.owner_phone_masked,
                                    })}
                                </p>
                                <OtpCodeField
                                    target={application.owner_phone_masked}
                                    resendIn={resendIn}
                                    resend={merchant.application.agreement.code()}
                                    error={errors.code ?? errors.onboarding}
                                />
                            </>
                        )}
                        <Button
                            type="submit"
                            size="lg"
                            className="w-full"
                            loading={processing}
                            disabled={!agreed || !opened}
                        >
                            {t(
                                codeSent
                                    ? 'agreement.accept'
                                    : 'agreement.send_code',
                            )}
                        </Button>
                    </>
                )}
            </Form>
        </OnboardingFrame>
    );
}
