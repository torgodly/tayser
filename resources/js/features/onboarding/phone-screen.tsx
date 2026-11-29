import { SmartPhone01Icon } from '@hugeicons/core-free-icons';
import { Form, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { AuthHeading } from '@/components/auth-heading';
import { PhoneInputField } from '@/components/phone-input-field';
import { ResultPanel } from '@/components/result-panel';
import { Button, buttonVariants } from '@/components/ui/button';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import merchant from '@/routes/merchant';
import { focusFirstError } from '@/lib/focus-first-error';

/**
 * MW-0.4 step 0.1 «رقم الهاتف» (4258:151402): the owner's phone, which gets a code. A number already linked to an
 * account shows «الرقم مسجّل مسبقاً» (4128:40240) with the way to sign in instead.
 */
export function PhoneScreen({
    registeredPhone,
}: {
    registeredPhone: string | null;
}) {
    const { t } = useTranslation('onboarding');
    const status = usePage().props.flash.status;
    const [retry, setRetry] = useState(false);

    if (status === 'phone_registered' && !retry) {
        return (
            <OnboardingFrame
                title={t('phone.registered_title')}
                variant="review"
            >
                <ResultPanel
                    layout="screen"
                    tone="info"
                    icon={SmartPhone01Icon}
                    title={t('phone.registered_title')}
                    description={t('phone.registered_description', {
                        phone: registeredPhone ?? '',
                    })}
                    actions={
                        <>
                            <Link
                                href={merchant.login()}
                                className={buttonVariants({ size: 'lg' })}
                            >
                                {t('phone.sign_in')}
                            </Link>
                            <Button
                                variant="ghost"
                                size="lg"
                                onClick={() => setRetry(true)}
                            >
                                {t('phone.other_number')}
                            </Button>
                        </>
                    }
                />
            </OnboardingFrame>
        );
    }

    return (
        <OnboardingFrame title={t('phone.title')}>
            <AuthHeading
                title={t('phone.title')}
                description={t('phone.description')}
            />
            <Form
                onError={() => focusFirstError()}
                noValidate
                {...merchant.apply.store.form()}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <PhoneInputField
                            label={t('phone.label')}
                            autoComplete="tel"
                            error={errors.phone ?? errors.code}
                        />
                        <Button
                            type="submit"
                            size="lg"
                            className="w-full"
                            loading={processing}
                        >
                            {t('phone.submit')}
                        </Button>
                    </>
                )}
            </Form>
        </OnboardingFrame>
    );
}
