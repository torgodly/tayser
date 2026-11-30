import {
    Clock01Icon,
    Location01Icon,
    UserIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatAmount, formatNumber } from '@/lib/format';

import { MoneyInput } from '../money-input';
import { toDirham } from '../price-notice';
import type { CategoryOption } from '../types';

type MainFields = { name: string; category: string; price: string };

/**
 * MW-2.1's main fields (4103:41129): the product name, then the price (money-03, «كان …» under it once changed) beside the
 * category; a changed price on a product with open orders warns that they keep the old price (4133:44881).
 */
export function EditMainFields({
    form,
    categories,
    initialPrice,
    focusPrice = false,
    initialDirham,
    openOrders,
}: {
    form: {
        data: MainFields;
        errors: Partial<Record<string, string>>;
        setData: <K extends keyof MainFields>(
            key: K,
            value: MainFields[K],
        ) => void;
    };
    categories: CategoryOption[];
    initialPrice: string;
    focusPrice?: boolean;
    initialDirham: number | null;
    openOrders: number;
}) {
    const { t, i18n } = useTranslation('products');
    const old =
        initialDirham === null
            ? null
            : formatAmount(initialDirham, i18n.language);
    const changed = toDirham(form.data.price) !== toDirham(initialPrice);

    return (
        <>
            <Field invalid={form.errors.name !== undefined}>
                <FieldLabel htmlFor="product-name">{t('edit.name')}</FieldLabel>
                <InputGroup>
                    <InputGroupAddon>
                        <Icon icon={UserIcon} />
                    </InputGroupAddon>
                    <InputGroupInput
                        id="product-name"
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.currentTarget.value)
                        }
                    />
                </InputGroup>
                {form.errors.name !== undefined && (
                    <FieldError>{form.errors.name}</FieldError>
                )}
            </Field>
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <Field
                    invalid={
                        form.errors.price !== undefined ||
                        form.errors.cash_price !== undefined
                    }
                >
                    <FieldLabel htmlFor="product-price">
                        {t('edit.price')}
                    </FieldLabel>
                    <MoneyInput
                        id="product-price"
                        icon
                        stepFocus={focusPrice}
                        value={form.data.price}
                        onChange={(price) => form.setData('price', price)}
                    />
                    {old !== null && changed && (
                        <FieldDescription>
                            {t('edit.was', { price: old })}
                        </FieldDescription>
                    )}
                    {(form.errors.price ?? form.errors.cash_price) !==
                        undefined && (
                        <FieldError>
                            {form.errors.price ?? form.errors.cash_price}
                        </FieldError>
                    )}
                </Field>
                <Field invalid={form.errors.category !== undefined}>
                    <FieldLabel>{t('edit.category')}</FieldLabel>
                    <Select
                        items={categories.map((category) => ({
                            value: category.public_id,
                            label: category.name,
                        }))}
                        value={form.data.category}
                        onValueChange={(value) =>
                            value !== null && form.setData('category', value)
                        }
                    >
                        <SelectTrigger
                            aria-label={t('edit.category')}
                            className="w-full"
                        >
                            <Icon icon={Location01Icon} />
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {categories.map((category) => (
                                <SelectItem
                                    key={category.public_id}
                                    value={category.public_id}
                                >
                                    {category.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    {form.errors.category !== undefined && (
                        <FieldError>{form.errors.category}</FieldError>
                    )}
                </Field>
            </div>
            {changed && openOrders > 0 && old !== null && (
                <Alert tone="warning" icon={Clock01Icon}>
                    <AlertTitle>
                        {t('edit.open_orders_title', {
                            count: openOrders,
                            formatted: formatNumber(openOrders, i18n.language),
                        })}
                    </AlertTitle>
                    <AlertDescription>
                        {t('edit.open_orders_description', { price: old })}
                    </AlertDescription>
                </Alert>
            )}
        </>
    );
}
