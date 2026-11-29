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
import { focusFirstError } from '@/lib/focus-first-error';

/**
 * MW-0.4 step 2 «بيانات النشاط» (4106:18436): prefilled from the commercial register («مُلئت من السجل التجاري ·
 * راجعها»): the store name customers see in Arabic and in English, the business type and the city (Mobile Select)
 * and the store's phone, as drawn (D8).
 */
export function BusinessStep({ application }: StepPageProps) {
    const { t } = useTranslation('onboarding');
    const scan = useDocumentUpload();
    const saved = application.business;
    const register = application.commercial_register;
    const category = saved?.category ?? null;
    const city = saved?.city ?? null;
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
                onError={() => focusFirstError()}
                noValidate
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
                        <StepField
                            name="trade_name_en"
                            label={t('business.trade_name_en')}
                            defaultValue={saved?.trade_name_en ?? ''}
                            dir="ltr"
                            className="text-end"
                            error={errors.trade_name_en}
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
                            name="store_phone"
                            type="tel"
                            label={t('business.store_phone')}
                            defaultValue={saved?.store_phone ?? ''}
                            dir="ltr"
                            inputMode="tel"
                            autoComplete="tel-national"
                            className="text-end"
                            error={errors.store_phone}
                        />
                        <StepActions step={2} processing={processing} />
                    </>
                )}
            </Form>
        </StepScreen>
    );
}
