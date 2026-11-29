import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { StackedSelectField } from '@/components/stacked-select-field';
import { ScanBanner } from '@/features/onboarding/scan-banner';
import { StepField } from '@/features/onboarding/step-field';
import { StepActions, StepScreen } from '@/features/onboarding/step-screen';
import type { StepPageProps } from '@/features/onboarding/types';
import { useChoiceOptions } from '@/features/onboarding/use-choice-options';
import { useDocumentUpload } from '@/features/onboarding/use-document-upload';
import merchant from '@/routes/merchant';

/**
 * MW-0.4 step 2 «بيانات النشاط» (4106:18436): prefilled from the commercial register («مُلئت من السجل التجاري ·
 * راجعها»): the store name customers see, the business type and the city (Mobile Select), and an optional e-mail.
 */
export function BusinessStep({ application }: StepPageProps) {
    const { t } = useTranslation('onboarding');
    const scan = useDocumentUpload();
    const saved = application.business;
    const register = application.commercial_register;
    const category = saved?.category ?? register?.activity ?? null;
    const city = saved?.city ?? register?.city ?? null;
    const categories = useChoiceOptions('categories', category);
    const cities = useChoiceOptions('cities', city);

    return (
        <StepScreen step={2}>
            {saved === null && register !== null && (
                <ScanBanner
                    message={t('business.scanned')}
                    actionLabel={t('actions.retake')}
                    onPick={(file) =>
                        scan.upload(
                            'scan',
                            merchant.application.commercialRegister.scan(),
                            file,
                        )
                    }
                    loading={scan.uploading !== null}
                />
            )}
            <Form
                {...merchant.application.business.form()}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <StepField
                            name="trade_name"
                            label={t('business.trade_name')}
                            defaultValue={
                                saved?.trade_name ?? register?.legal_name ?? ''
                            }
                            error={errors.trade_name}
                        />
                        <StackedSelectField
                            name="category"
                            label={t('business.category')}
                            options={categories}
                            defaultValue={category}
                            placeholder={t('business.choose')}
                            error={errors.category}
                        />
                        <StackedSelectField
                            name="city"
                            label={t('business.city')}
                            options={cities}
                            defaultValue={city}
                            placeholder={t('business.choose')}
                            error={errors.city}
                        />
                        <StepField
                            name="email"
                            type="email"
                            dir="ltr"
                            className="text-end"
                            label={t('business.email')}
                            hint={t('business.email_hint')}
                            defaultValue={saved?.email ?? ''}
                            error={errors.email}
                        />
                        <StepActions step={2} processing={processing} />
                    </>
                )}
            </Form>
        </StepScreen>
    );
}
