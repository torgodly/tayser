import { useTranslation } from 'react-i18next';

import { Field, FieldLabel } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';

import { OptionGroup } from '../edit/option-group';
import { MoneyField } from '../money-field';
import { OptionalSection } from './optional-section';
import type { ProductForm } from './product-form';

type Change = <K extends keyof ProductForm>(
    key: K,
    value: ProductForm[K],
) => void;

const EXTRA = ['cash_price', 'compare_at', 'cost', 'delivery_fee'] as const;

/**
 * The optional parts of MW-2.2 (4103:42271), collapsed: options (colour, capacity; each combination becomes a
 * variant whose stock is set in «الخيارات والمخزون» later), extra prices, and the details (description).
 */
export function CreateOptional({
    form,
    cashOnly,
    onChange,
}: {
    form: { data: ProductForm; errors: Partial<Record<string, string>> };
    cashOnly: boolean;
    onChange: Change;
}) {
    const { t } = useTranslation('products');

    return (
        <div className="flex flex-col gap-3">
            <OptionalSection label={t('create.optional_options')}>
                {form.data.groups.map((group, index) => (
                    <OptionGroup
                        key={group.name}
                        name={group.name}
                        values={group.values}
                        selected={group.selected}
                        locked={[]}
                        onChange={(values, selected) =>
                            onChange(
                                'groups',
                                form.data.groups.map((each, at) =>
                                    at === index
                                        ? { ...each, values, selected }
                                        : each,
                                ),
                            )
                        }
                    />
                ))}
                <p className="text-xs text-muted-foreground">
                    {t('create.options_stock_hint')}
                </p>
            </OptionalSection>
            <OptionalSection label={t('create.optional_prices')}>
                {EXTRA.filter((key) => !(cashOnly && key === 'cash_price')).map(
                    (key) => (
                        <MoneyField
                            key={key}
                            id={`new-${key}`}
                            label={t(`prices.${key}`)}
                            hint={t(`prices.${key}_hint_new`)}
                            placeholder={
                                key === 'delivery_fee'
                                    ? t('prices.free')
                                    : undefined
                            }
                            value={form.data[key]}
                            error={form.errors[key]}
                            onChange={(value) => onChange(key, value)}
                        />
                    ),
                )}
            </OptionalSection>
            <OptionalSection label={t('create.optional_details')}>
                <Field>
                    <FieldLabel htmlFor="new-description">
                        {t('create.description')}
                    </FieldLabel>
                    <Textarea
                        id="new-description"
                        value={form.data.description}
                        onChange={(event) =>
                            onChange('description', event.currentTarget.value)
                        }
                    />
                </Field>
            </OptionalSection>
        </div>
    );
}
