import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ScanBanner } from '@/features/onboarding/scan-banner';
import { StepField } from '@/features/onboarding/step-field';
import { StepNotice } from '@/features/onboarding/step-notice';
import { StepActions, StepScreen } from '@/features/onboarding/step-screen';
import type { StepPageProps } from '@/features/onboarding/types';
import { useDocumentUpload } from '@/features/onboarding/use-document-upload';
import { useStepRefusal } from '@/features/onboarding/use-step-refusal';
import merchant from '@/routes/merchant';

/**
 * MW-0.4 step 1 «السجل التجاري» (4106:18277): the register photo is read and the fields filled in («مُلئت تلقائياً
 * من صورة السجل · أعد التصوير»); the applicant confirms or corrects them. Refusals: unreadable photo (4128:40298),
 * register already linked to a store (4128:40515).
 */
export function CommercialRegisterStep({
    application,
    reading,
    refusal,
}: StepPageProps) {
    const { t } = useTranslation('onboarding');
    const notice = useStepRefusal(refusal);
    const scan = useDocumentUpload();
    const saved = application.commercial_register;
    const value = (field: keyof NonNullable<typeof saved>) =>
        reading?.[field] ?? saved?.[field] ?? '';
    const pick = (file: File) =>
        scan.upload(
            'scan',
            merchant.application.commercialRegister.scan(),
            file,
        );

    if (notice.refusal !== null) {
        return (
            <StepNotice
                refusal={notice.refusal}
                onDismiss={notice.dismiss}
                onPick={pick}
                uploading={scan.uploading !== null}
            />
        );
    }

    return (
        <StepScreen step={1}>
            <ScanBanner
                message={t(
                    reading === null
                        ? 'register.scan_prompt'
                        : 'register.scanned',
                )}
                actionLabel={t(
                    reading === null && saved === null
                        ? 'actions.scan'
                        : 'actions.retake',
                )}
                onPick={pick}
                loading={scan.uploading !== null}
            />
            <Form
                key={JSON.stringify(reading)}
                {...merchant.application.commercialRegister.form()}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <StepField
                            name="cr_number"
                            label={t('register.cr_number')}
                            defaultValue={value('cr_number')}
                            dir="ltr"
                            className="text-end"
                            error={errors.cr_number}
                        />
                        <StepField
                            name="expires_on"
                            type="date"
                            label={t('register.expires_on')}
                            defaultValue={value('expires_on')}
                            error={errors.expires_on}
                        />
                        <StepField
                            name="legal_name"
                            label={t('register.legal_name')}
                            defaultValue={value('legal_name')}
                            error={errors.legal_name}
                        />
                        <StepField
                            name="activity"
                            label={t('register.activity')}
                            defaultValue={value('activity')}
                            error={errors.activity}
                        />
                        <StepField
                            name="city"
                            label={t('register.city')}
                            defaultValue={value('city')}
                            error={errors.city}
                        />
                        <StepActions step={1} processing={processing} />
                    </>
                )}
            </Form>
        </StepScreen>
    );
}
