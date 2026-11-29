import { Location01Icon } from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatMoney } from '@/lib/format';

import { MoneyInput } from '../money-input';
import type { CategoryOption, CustomerQuote } from '../types';
import type { ProductForm } from './product-form';

type Change = <K extends keyof ProductForm>(
    key: K,
    value: ProductForm[K],
) => void;

/**
 * «المنتج» and «السعر والمخزون» of MW-2.2 (4103:42271): the name, the category beside the brand, the category's
 * condition, then the price beside the warranty with «يراه الزبون … · 12 × … شهرياً» from the server's pricing.
 */
export function CreateProductFields({
    form,
    categories,
    quote,
    check,
    cashOnly,
    onChange,
}: {
    form: { data: ProductForm; errors: Partial<Record<string, string>> };
    categories: CategoryOption[];
    quote: CustomerQuote | null;
    check: ReactNode;
    cashOnly: boolean;
    onChange: Change;
}) {
    const { t, i18n } = useTranslation('products');
    const money = (dirham: number) => formatMoney(dirham, i18n.language);
    const customer = cashOnly ? quote?.cash_price : quote?.installment_price;
    const priceError = form.errors.price ?? form.errors.cash_price;

    return (
        <>
            <h3 className="text-base font-bold text-foreground">
                {t('create.product')}
            </h3>
            <Field invalid={form.errors.name !== undefined} required>
                <FieldLabel htmlFor="new-name">{t('create.name')}</FieldLabel>
                <Input
                    id="new-name"
                    value={form.data.name}
                    onChange={(event) =>
                        onChange('name', event.currentTarget.value)
                    }
                />
                {form.errors.name !== undefined && (
                    <FieldError>{form.errors.name}</FieldError>
                )}
            </Field>
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <Field invalid={form.errors.category !== undefined}>
                    <FieldLabel>{t('create.category')}</FieldLabel>
                    <Select
                        items={categories.map((each) => ({
                            value: each.public_id,
                            label: each.name,
                        }))}
                        value={form.data.category}
                        onValueChange={(value) =>
                            value !== null && onChange('category', value)
                        }
                    >
                        <SelectTrigger
                            aria-label={t('create.category')}
                            className="w-full"
                        >
                            <Icon icon={Location01Icon} />
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {categories.map((each) => (
                                <SelectItem
                                    key={each.public_id}
                                    value={each.public_id}
                                >
                                    {each.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </Field>
                <Field>
                    <FieldLabel htmlFor="new-brand">
                        {t('create.brand')}
                    </FieldLabel>
                    <Input
                        id="new-brand"
                        value={form.data.brand}
                        onChange={(event) =>
                            onChange('brand', event.currentTarget.value)
                        }
                    />
                </Field>
            </div>
            {check}
            <h3 className="text-base font-bold text-foreground">
                {t('create.price_and_stock')}
            </h3>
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
                </Field>
                <Field>
                    <FieldLabel htmlFor="new-warranty">
                        {t('create.warranty')}
                    </FieldLabel>
                    <Input
                        id="new-warranty"
                        value={form.data.warranty}
                        onChange={(event) =>
                            onChange('warranty', event.currentTarget.value)
                        }
                    />
                </Field>
            </div>
            {customer !== undefined && customer !== null && (
                <FieldDescription>
                    {quote?.plan !== null &&
                    quote?.plan !== undefined &&
                    !cashOnly
                        ? t('create.customer_sees_plan', {
                              price: money(customer),
                              months: quote.plan.months,
                              monthly: money(quote.plan.monthly_amount),
                          })
                        : t('create.customer_sees', { price: money(customer) })}
                </FieldDescription>
            )}
            {priceError !== undefined && <FieldError>{priceError}</FieldError>}
        </>
    );
}
