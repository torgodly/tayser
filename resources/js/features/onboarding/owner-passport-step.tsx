import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { StackedSelectField } from '@/components/stacked-select-field';
import { ScanBanner } from '@/features/onboarding/scan-banner';
import { StepField } from '@/features/onboarding/step-field';
import { StepNotice } from '@/features/onboarding/step-notice';
import { StepActions, StepScreen } from '@/features/onboarding/step-screen';
import type { StepPageProps } from '@/features/onboarding/types';
import { useDocumentUpload } from '@/features/onboarding/use-document-upload';
import { useStepRefusal } from '@/features/onboarding/use-step-refusal';
import merchant from '@/routes/merchant';

const NATIONALITIES = ['LBY', 'EGY', 'TUN', 'SDN'] as const;

/**
 * MW-0.4 step 3 «جواز المالك» (4106:18601): the passport page and its machine-readable zone are read, the applicant
 * confirms the name, number, dates and nationality. Refusals: unreadable page (4128:40573), expired passport
 * (4128:40631, no way forward until a valid one is given).
 */
export function OwnerPassportStep({
    application,
    reading,
    refusal,
}: StepPageProps) {
    const { t } = useTranslation('onboarding');
    const notice = useStepRefusal(refusal);
    const scan = useDocumentUpload();
    const saved = application.passport;
    const value = (field: keyof NonNullable<typeof saved>) =>
        reading?.[field] ?? saved?.[field] ?? '';
    const pick = (file: File) =>
        scan.upload('scan', merchant.application.ownerPassport.scan(), file);
    const nationalities = NATIONALITIES.map((code) => ({
        value: code,
        label: t(`nationalities.${code}`),
    }));

    if (notice.refusal !== null) {
        return (
            <StepNotice
                refusal={notice.refusal}
                subject="passport"
                onDismiss={notice.dismiss}
                onPick={pick}
                uploading={scan.uploading !== null}
            />
        );
    }

    return (
        <StepScreen step={3}>
            <ScanBanner
                message={t(
                    reading === null
                        ? 'passport.scan_prompt'
                        : 'passport.scanned',
                )}
                actionLabel={t(
                    saved === null && reading === null
                        ? 'actions.scan'
                        : 'actions.retake',
                )}
                onPick={pick}
                loading={scan.uploading !== null}
            />
            <Form
                key={JSON.stringify(reading)}
                {...merchant.application.ownerPassport.form()}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <StepField
                            name="full_name"
                            label={t('passport.full_name')}
                            defaultValue={value('full_name')}
                            required
                            error={errors.full_name}
                        />
                        <StepField
                            name="passport_number"
                            label={t('passport.number')}
                            defaultValue={value('passport_number')}
                            dir="ltr"
                            className="text-end"
                            required
                            error={errors.passport_number}
                        />
                        <div className="grid w-full grid-cols-2 gap-3">
                            <StepField
                                name="birth_date"
                                type="date"
                                label={t('passport.birth_date')}
                                defaultValue={value('birth_date')}
                                error={errors.birth_date}
                            />
                            <StepField
                                name="expires_on"
                                type="date"
                                label={t('passport.expires_on')}
                                defaultValue={value('expires_on')}
                                error={errors.expires_on}
                            />
                        </div>
                        <StackedSelectField
                            name="nationality"
                            label={t('passport.nationality')}
                            options={nationalities}
                            defaultValue={value('nationality') || 'LBY'}
                            error={errors.nationality}
                        />
                        <StepActions step={3} processing={processing} />
                    </>
                )}
            </Form>
        </StepScreen>
    );
}
