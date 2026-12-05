import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ChoiceList } from '@/components/choice-list';
import { FormMessage } from '@/components/form-message';
import { ResultDialog, ResultDialogActions } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { NoDriversContent } from './no-drivers-content';
import { deliveryArea, driverFirstName, driverLoad } from './delivery-text';
import type { DeliveryDetails } from './types';

/**
 * «تعيين سائق · TS-10529» (MW-4.1 4160:66271): where it goes and what the driver is texted, the active drivers of the
 * order's branch (least loaded first; the first is chosen), «تعيين سالم وإرسال الرسالة» and «إلغاء». Without an active
 * driver (4160:66965): add one, or turn the order into a pickup from the branch.
 */
export function AssignDialog({
    order,
    canAddDriver,
    onClose,
}: {
    order: DeliveryDetails;
    canAddDriver: boolean;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('delivery');
    const current = order.deliveries.at(-1)?.driver?.public_id ?? null;
    const [chosen, setChosen] = useState<string | null>(
        order.drivers.find((driver) => driver.public_id !== current)
            ?.public_id ??
            order.drivers[0]?.public_id ??
            null,
    );
    const driver = order.drivers.find((each) => each.public_id === chosen);

    return (
        <ResultDialog
            title={t('assign.title', { reference: order.reference })}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            {order.drivers.length === 0 || driver === undefined ? (
                <NoDriversContent order={order} canAddDriver={canAddDriver} />
            ) : (
                <Form
                    {...merchant.delivery.driver.store.form(order.public_id)}
                    transform={(data) => ({
                        ...data,
                        driver: driver.public_id,
                    })}
                    options={{ preserveScroll: true }}
                    className="flex flex-col gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <p className="text-sm text-foreground-secondary">
                                {t('assign.description', {
                                    area: deliveryArea(order.delivery_address),
                                    product: order.items[0]?.name ?? '',
                                })}
                            </p>
                            <ChoiceList
                                label={t('assign.list')}
                                chosen={chosen}
                                onChoose={setChosen}
                                choices={order.drivers.map((each) => ({
                                    value: each.public_id,
                                    label:
                                        each.vehicle === null
                                            ? each.short_name
                                            : t('assign.name', {
                                                  name: each.short_name,
                                                  vehicle: each.vehicle,
                                              }),
                                    description: driverLoad(
                                        t,
                                        each,
                                        i18n.language,
                                    ),
                                }))}
                            />
                            {(errors.driver ?? errors.order) !== undefined && (
                                <FormMessage>
                                    {errors.driver ?? errors.order}
                                </FormMessage>
                            )}
                            <ResultDialogActions spacing="form">
                                <Button
                                    type="submit"
                                    size="xl"
                                    loading={processing}
                                >
                                    {t('assign.submit', {
                                        driver: driverFirstName(driver),
                                    })}
                                </Button>
                                <Button
                                    type="button"
                                    size="xl"
                                    variant="ghost"
                                    onClick={onClose}
                                >
                                    {t('assign.cancel')}
                                </Button>
                            </ResultDialogActions>
                        </>
                    )}
                </Form>
            )}
        </ResultDialog>
    );
}
