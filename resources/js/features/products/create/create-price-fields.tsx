import { useTranslation } from 'react-i18next';

import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
    InputGroupText,
} from '@/components/ui/input-group';
import { formatMoney, formatNumber } from '@/lib/format';

import { MoneyInput } from '../money-input';
import type { CustomerQuote } from '../types';
import type { ProductForm } from './product-form';

/**
 * «السعر والمخزون» of MW-2.2 (4103:42271): the price beside the warranty (whole months), with «يراه الزبون … · 12 ×
 * … شهرياً» from the server's pricing under the price, inside its field.
 */
export function CreatePriceFields({
    form,
    quote,
    cashOnly,
    onChange,
}: {
    form: { data: ProductForm; errors: Partial<Record<string, string>> };
    quote: CustomerQuote | null;
    cashOnly: boolean;
    onChange: <K extends keyof ProductForm>(
        key: K,
        value: ProductForm[K],
    ) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const money = (dirham: number) => formatMoney(dirham, i18n.language);
    const customer = cashOnly ? quote?.cash_price : quote?.installment_price;
    const priceError = form.errors.price ?? form.errors.cash_price;

    return (
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Field invalid={priceError !== undefined} required>
                <FieldLabel htmlFor="new-price">
                    {t(cashOnly ? 'create.cash_price' : 'create.price')}
                </FieldLabel>
                <MoneyInput
                    id="new-price"
                    value={form.data.price}
                    invalid={priceError !== undefined}
                    onChange={(value) => onChange('price', value)}
                />
                {customer !== undefined && customer !== null && (
                    <FieldDescription className="whitespace-nowrap">
                        {quote?.plan !== null &&
                        quote?.plan !== undefined &&
                        !cashOnly
                            ? t('create.customer_sees_plan', {
                                  price: money(customer),
                                  months: formatNumber(
                                      quote.plan.months,
                                      i18n.language,
                                  ),
                                  monthly: money(quote.plan.monthly_amount),
                              })
                            : t('create.customer_sees', {
                                  price: money(customer),
                              })}
                    </FieldDescription>
                )}
                {priceError !== undefined && (
                    <FieldError>{priceError}</FieldError>
                )}
            </Field>
            <Field invalid={form.errors.warranty_months !== undefined}>
                <FieldLabel htmlFor="new-warranty">
                    {t('create.warranty')}
                </FieldLabel>
                <InputGroup>
                    <InputGroupInput
                        id="new-warranty"
                        type="number"
                        inputMode="numeric"
                        dir="ltr"
                        min={0}
                        max={120}
                        className="text-start"
                        placeholder={t('create.warranty_placeholder')}
                        value={form.data.warranty}
                        onChange={(event) =>
                            onChange('warranty', event.currentTarget.value)
                        }
                    />
                    <InputGroupAddon align="inline-end">
                        <InputGroupText>
                            {t('create.warranty_unit')}
                        </InputGroupText>
                    </InputGroupAddon>
                </InputGroup>
                {form.errors.warranty_months !== undefined && (
                    <FieldError>{form.errors.warranty_months}</FieldError>
                )}
            </Field>
        </div>
    );
}
