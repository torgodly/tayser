import { Location01Icon } from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

import type { CategoryOption, CustomerQuote } from '../types';
import { CreatePriceFields } from './create-price-fields';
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
    const { t } = useTranslation('products');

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
                <Field invalid={form.errors.category !== undefined} required>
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
                            <SelectValue
                                placeholder={t('create.category_placeholder')}
                            />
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
                    {form.errors.category !== undefined && (
                        <FieldError>{form.errors.category}</FieldError>
                    )}
                </Field>
                <Field invalid={form.errors.brand !== undefined}>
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
                    {form.errors.brand !== undefined && (
                        <FieldError>{form.errors.brand}</FieldError>
                    )}
                </Field>
            </div>
            {check}
            <h3 className="text-base font-bold text-foreground">
                {t('create.price_and_stock')}
            </h3>
            <CreatePriceFields
                form={form}
                quote={quote}
                cashOnly={cashOnly}
                onChange={onChange}
            />
        </>
    );
}
