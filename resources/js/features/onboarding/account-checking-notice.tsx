import { BankIcon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { InfoRows } from '@/components/info-rows';
import { ResultPanel } from '@/components/result-panel';
import { buttonVariants } from '@/components/ui/button';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import type { Application } from '@/features/onboarding/types';
import merchant from '@/routes/merchant';

/**
 * MW-0.4 «نتحقق من الحساب» (4128:40741): the account was saved; Tayser and the bank confirm it after approval, so the
 * applicant continues meanwhile («متابعة الطلب» goes to step 7).
 */
export function AccountCheckingNotice({
    account,
}: {
    account: NonNullable<Application['transfer_account']>;
}) {
    const { t } = useTranslation('onboarding');

    return (
        <OnboardingFrame title={t('account.checking_title')} variant="review">
            <ResultPanel
                layout="screen"
                tone="info"
                icon={BankIcon}
                title={t('account.checking_title')}
                description={t('account.checking_description')}
                actions={
                    <Link
                        href={merchant.application.step('sales-settings')}
                        className={buttonVariants({ size: 'lg' })}
                    >
                        {t('account.continue')}
                    </Link>
                }
            >
                <InfoRows
                    rows={[
                        {
                            label: t('account.bank'),
                            value: account.bank?.name ?? '',
                        },
                        {
                            label: t('account.account'),
                            value: <bdi dir="ltr">{account.iban_masked}</bdi>,
                        },
                        {
                            label: t('account.status'),
                            value: t('account.checking'),
                            tone: 'success',
                        },
                    ]}
                />
            </ResultPanel>
        </OnboardingFrame>
    );
}
