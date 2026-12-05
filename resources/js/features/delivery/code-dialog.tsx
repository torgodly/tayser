import { Form } from '@inertiajs/react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import {
    isPickupCodeReady,
    PICKUP_CODE_MAX,
    PICKUP_CODE_MIN,
    PickupCodeInput,
} from '@/components/pickup-code-input';
import { ResultDialog, ResultDialogActions } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { focusFirstError } from '@/lib/focus-first-error';
import merchant from '@/routes/merchant';

import { driverFirstName } from './delivery-text';
import type { DeliveryDetails } from './types';

/**
 * «الرمز من السائق» (MW-4.1 4159:62234): ask the driver to read the code in the customer's app at the door, one slot
 * per digit, «تأكيد التسليم». The window opens on its title. The slots follow `pickup_code_length`, but 4 to 8 digits
 * are taken (an older code stays valid). A wrong code says how many tries are left and puts focus back in the empty
 * slots; three lock it for 15 minutes. Codes do not rotate (ADR 0006 Fulfilment §2), so Figma's «يتغير الرمز كل 5
 * دقائق» hint is not shown (as in MW-1.4).
 */
export function CodeDialog({
    order,
    length,
    onClose,
}: {
    order: DeliveryDetails;
    length: number;
    onClose: () => void;
}) {
    const { t } = useTranslation('delivery');
    const id = useId();
    const [code, setCode] = useState('');
    const complete = isPickupCodeReady(code);
    const driver = driverFirstName(order.deliveries.at(-1)?.driver);

    return (
        <ResultDialog
            title={t('code.title')}
            open
            focusStep="title"
            onOpenChange={(open) => !open && onClose()}
        >
            <Form
                {...merchant.delivery.handover.store.form(order.public_id)}
                transform={(data) => ({ ...data, code })}
                options={{ preserveScroll: true }}
                onBefore={() => complete}
                onError={() => {
                    setCode('');
                    focusFirstError();
                }}
                className="flex flex-col gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <p className="text-sm text-foreground-secondary">
                            {t('code.description', { driver })}
                        </p>
                        <Field
                            invalid={errors.code !== undefined}
                            className="items-center gap-3 text-center"
                        >
                            <FieldLabel htmlFor={id} className="sr-only">
                                {t('code.label', {
                                    min: PICKUP_CODE_MIN,
                                    max: PICKUP_CODE_MAX,
                                })}
                            </FieldLabel>
                            <PickupCodeInput
                                id={id}
                                length={length}
                                value={code}
                                onChange={setCode}
                                invalid={errors.code !== undefined}
                            />
                            {errors.code === undefined &&
                            errors.order === undefined ? (
                                <FieldDescription className="text-center">
                                    {t('code.hint')}
                                </FieldDescription>
                            ) : (
                                <FieldError className="justify-center">
                                    {errors.code ?? errors.order}
                                </FieldError>
                            )}
                        </Field>
                        <ResultDialogActions>
                            <Button
                                type="submit"
                                size="xl"
                                variant={complete ? 'default' : 'tinted'}
                                aria-disabled={!complete || undefined}
                                loading={processing}
                            >
                                {t('code.submit')}
                            </Button>
                        </ResultDialogActions>
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
