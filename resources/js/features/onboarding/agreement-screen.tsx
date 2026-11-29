import { Pdf01Icon } from '@hugeicons/core-free-icons';
import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { CheckOption } from '@/components/check-option';
import { InfoRows } from '@/components/info-rows';
import { OtpCodeField } from '@/components/otp-code-field';
import { Button } from '@/components/ui/button';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import { ReviewCell } from '@/features/onboarding/review-cell';
import { StatusHead } from '@/features/onboarding/status-head';
import type { Application } from '@/features/onboarding/types';
import { formatMoney, formatPercent } from '@/lib/format';
import merchant from '@/routes/merchant';

export type AgreementTerms = {
    rate_bps: number;
    example_price: number;
    example_customer_price: number;
    example_installment: number;
    example_share: number;
    banks: string[];
};

type AgreementScreenProps = {
    application: Application;
    terms: AgreementTerms;
    codeSent: boolean;
    resendIn: number;
};

/**
 * MW-0.5 «اتفاقية التاجر» (4107:17318): after approval, the basic terms (the rate p with a worked example, monthly
 * transfers from the bank, the share of an installment), the consent and «تأكيد بالرمز»; the SMS code activates the
 * store.
 */
export function AgreementScreen({
    application,
    terms,
    codeSent,
    resendIn,
}: AgreementScreenProps) {
    const { t, i18n } = useTranslation('onboarding');
    const [agreed, setAgreed] = useState(codeSent);
    const money = (dirham: number) => formatMoney(dirham, i18n.language);
    const action = codeSent
        ? merchant.application.agreement.accept.form()
        : merchant.application.agreement.code.form();

    return (
        <OnboardingFrame title={t('agreement.title')} variant="review">
            <div className="flex w-full flex-col gap-3">
                <StatusHead
                    tone="success"
                    tag={t('agreement.tag')}
                    title={t('agreement.title')}
                />
                <InfoRows
                    heading={t('agreement.terms')}
                    rows={[
                        {
                            label: t('agreement.rate'),
                            value: t('agreement.rate_value'),
                        },
                        {
                            label: t('agreement.example', {
                                price: money(terms.example_price),
                                customer: money(terms.example_customer_price),
                            }),
                            value: (
                                <bdi dir="ltr">
                                    {formatPercent(
                                        terms.rate_bps / 100,
                                        i18n.language,
                                    )}
                                </bdi>
                            ),
                        },
                        {
                            label: t('agreement.transfers'),
                            value: t('agreement.transfers_value'),
                        },
                        {
                            label: t('agreement.banks'),
                            value: terms.banks.join(
                                t('agreement.list_separator'),
                            ),
                        },
                        {
                            label: t('agreement.share', {
                                installment: money(terms.example_installment),
                            }),
                            value: money(terms.example_share),
                        },
                    ]}
                />
            </div>
            <ul className="flex w-full flex-col rounded-2xl bg-subtle py-1">
                <ReviewCell
                    icon={Pdf01Icon}
                    title={t('agreement.document')}
                    detail={t('agreement.document_hint')}
                    href={null}
                />
            </ul>
            <Form
                {...action}
                resetOnError={['code']}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <CheckOption
                            name="agreed"
                            label={t('agreement.consent')}
                            checked={agreed}
                            onCheckedChange={setAgreed}
                        />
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
                            disabled={!agreed}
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
