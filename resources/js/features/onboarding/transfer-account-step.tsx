import { Form, usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { StackedSelectField } from '@/components/stacked-select-field';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { FormMessage } from '@/components/form-message';
import { AccountCheckingNotice } from '@/features/onboarding/account-checking-notice';
import { StepField } from '@/features/onboarding/step-field';
import { StepNotice } from '@/features/onboarding/step-notice';
import { StepActions, StepScreen } from '@/features/onboarding/step-screen';
import type { StepPageProps } from '@/features/onboarding/types';
import { useStepRefusal } from '@/features/onboarding/use-step-refusal';
import merchant from '@/routes/merchant';
import { focusFirstError } from '@/lib/focus-first-error';

/**
 * MW-0.4 step 6 «حساب التحويل» (4106:19037): the partner bank (Mobile Select), the IBAN and the holder name, which
 * must be the register's legal name (Alert Info). After saving: «نتحقق من الحساب» (4128:40741); a different holder:
 * «الحساب لا يطابق» (4128:40963).
 */
export function TransferAccountStep({
    application,
    banks,
    refusal,
}: StepPageProps) {
    const { t } = useTranslation('onboarding');
    const notice = useStepRefusal(refusal);
    const status = usePage().props.flash.status;
    const saved = application.transfer_account;
    // What was typed before a refusal («تعديل الحساب» returns to it, QA MW0-10).
    const typed = refusal?.reason === 'holder_mismatch' ? refusal : null;

    if (notice.refusal !== null) {
        return (
            <StepNotice refusal={notice.refusal} onDismiss={notice.dismiss} />
        );
    }

    if (status === 'account_checking' && saved !== null) {
        return <AccountCheckingNotice account={saved} />;
    }

    return (
        <StepScreen step={6}>
            <Form
                onError={() => focusFirstError()}
                noValidate
                {...merchant.application.transferAccount.form()}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <StackedSelectField
                            name="bank"
                            label={t('account.bank')}
                            options={banks.map((bank) => ({
                                value: bank.public_id,
                                label: bank.name,
                            }))}
                            defaultValue={
                                typed?.bank ??
                                saved?.bank?.public_id ??
                                banks[0]?.public_id ??
                                null
                            }
                            error={errors.bank}
                        />
                        <StepField
                            name="iban"
                            label={t('account.iban')}
                            dir="ltr"
                            className="text-end"
                            autoComplete="off"
                            defaultValue={typed?.iban ?? ''}
                            hint={
                                saved === null
                                    ? undefined
                                    : t('account.iban_saved', {
                                          iban: saved.iban_masked,
                                      })
                            }
                            error={errors.iban ?? errors.transfer_account}
                        />
                        <StepField
                            name="holder_name"
                            label={t('account.holder')}
                            defaultValue={
                                typed?.holder_name ??
                                saved?.holder_name ??
                                application.commercial_register?.legal_name ??
                                ''
                            }
                            error={errors.holder_name}
                        />
                        <Alert tone="info">
                            <AlertTitle>{t('account.alert_title')}</AlertTitle>
                            <AlertDescription>
                                {t('account.alert_description')}
                            </AlertDescription>
                        </Alert>
                        {errors.onboarding !== undefined && (
                            <FormMessage>{errors.onboarding}</FormMessage>
                        )}
                        <StepActions step={6} processing={processing} />
                    </>
                )}
            </Form>
        </StepScreen>
    );
}
