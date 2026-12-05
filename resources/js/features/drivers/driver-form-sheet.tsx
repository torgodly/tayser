import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { Button } from '@/components/ui/button';
import { focusFirstError } from '@/lib/focus-first-error';
import merchant from '@/routes/merchant';

import { DriverFormFields } from './driver-form-fields';
import type { DriverRow, DriversPageProps } from './types';

/**
 * «إضافة سائق» / «تعديل بيانات فرج ك.» (MW-4.4 4160:67650, 4165:167414; the inline-end panel): for organisation only
 * (no account, no app), the full name and phone (required), the branch and the vehicle (optional, it helps choose
 * the driver), «حفظ السائق» / «حفظ التعديلات» and «إلغاء». A phone another driver has is refused under the field
 * (4160:68375 «الرقم مسجّل»).
 */
export function DriverFormSheet({
    driver,
    branches,
    defaultBranch,
    onClose,
}: {
    driver: DriverRow | null;
    branches: DriversPageProps['branches'];
    defaultBranch: string | null;
    onClose: () => void;
}) {
    const { t } = useTranslation('drivers');
    const route =
        driver === null
            ? merchant.delivery.drivers.store.form()
            : merchant.delivery.drivers.update.form(driver.public_id);

    return (
        <DetailSheet
            title={
                driver === null
                    ? t('form.add_title')
                    : t('form.edit_title', { name: driver.short_name })
            }
            variant="flow"
            open
            focusTitle
            onOpenChange={(open) => !open && onClose()}
        >
            <Form
                {...route}
                options={{ preserveScroll: true }}
                onSuccess={onClose}
                onError={() => focusFirstError()}
                className="flex flex-col gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <p className="text-sm text-foreground-secondary">
                            {t('form.description')}
                        </p>
                        <DriverFormFields
                            driver={driver}
                            branches={branches}
                            branch={
                                driver?.branch.public_id ??
                                defaultBranch ??
                                branches[0]?.public_id ??
                                null
                            }
                            errors={errors}
                        />
                        <div className="flex flex-col gap-2.5 pt-3">
                            <Button
                                type="submit"
                                size="xl"
                                loading={processing}
                            >
                                {t(
                                    driver === null
                                        ? 'form.save'
                                        : 'form.save_changes',
                                )}
                            </Button>
                            <Button
                                type="button"
                                size="xl"
                                variant="ghost"
                                onClick={onClose}
                            >
                                {t('form.cancel')}
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </DetailSheet>
    );
}
