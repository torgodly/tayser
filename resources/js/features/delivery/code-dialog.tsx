import { Form } from '@inertiajs/react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { onlyLatinDigits } from '@/lib/digits';
import merchant from '@/routes/merchant';

import { driverFirstName } from './delivery-text';
import type { DeliveryDetails } from './types';

/**
 * «الرمز من السائق» (MW-4.1 4159:62234): ask the driver to read the code in the customer's app at the door, one slot
 * per digit, «تأكيد التسليم». A wrong code says how many tries are left; three lock it for 15 minutes. Codes do not
 * rotate (ADR 0006 Fulfilment §2), so Figma's «يتغير الرمز كل 5 دقائق» hint is not shown (as in MW-1.4).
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
    const complete = code.length === length;
    const driver = driverFirstName(order.deliveries.at(-1)?.driver);

    return (
        <ResultDialog
            title={t('code.title')}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            <Form
                {...merchant.delivery.handover.store.form(order.public_id)}
                transform={(data) => ({ ...data, code })}
                options={{ preserveScroll: true }}
                onBefore={() => complete}
                onError={() => setCode('')}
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
                                {t('code.label', { count: length })}
                            </FieldLabel>
                            <InputOTP
                                id={id}
                                autoFocus
                                maxLength={length}
                                value={code}
                                onChange={(value) =>
                                    setCode(onlyLatinDigits(value))
                                }
                                disabled={processing}
                                aria-invalid={
                                    errors.code !== undefined || undefined
                                }
                                containerClassName="justify-center"
                            >
                                <InputOTPGroup>
                                    {Array.from({ length }, (_, index) => (
                                        <InputOTPSlot
                                            key={index}
                                            index={index}
                                        />
                                    ))}
                                </InputOTPGroup>
                            </InputOTP>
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
                        <div className="flex flex-col gap-2.5 pt-3 pb-8.5">
                            <Button
                                type="submit"
                                size="xl"
                                variant={complete ? 'default' : 'tinted'}
                                aria-disabled={!complete || undefined}
                                loading={processing}
                            >
                                {t('code.submit')}
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
