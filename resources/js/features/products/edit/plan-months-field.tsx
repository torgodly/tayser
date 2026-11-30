import { useTranslation } from 'react-i18next';

import { Checkbox } from '@/components/ui/checkbox';
import { FormMessage } from '@/components/form-message';
import {
    Field,
    FieldLabel,
    FieldSet,
    FieldLegend,
} from '@/components/ui/field';
import { formatNumber } from '@/lib/format';

/**
 * «المدد المتاحة لهذا المنتج» (MW-2.1 4119:26168): a checkbox per plan length the store offers; the total is the same
 * for every length, only the monthly amount changes.
 */
export function PlanMonthsField({
    offered,
    value,
    error,
    onChange,
}: {
    offered: number[];
    value: number[];
    error?: string;
    onChange: (months: number[]) => void;
}) {
    const { t, i18n } = useTranslation('products');

    return (
        <FieldSet className="gap-3">
            <FieldLegend className="text-sm font-bold text-foreground">
                {t('prices.plan_months')}
            </FieldLegend>
            {offered.map((months) => (
                <Field key={months} orientation="horizontal">
                    <Checkbox
                        id={`plan-${months}`}
                        checked={value.includes(months)}
                        onCheckedChange={(checked) =>
                            onChange(
                                checked
                                    ? [...value, months].sort((a, b) => a - b)
                                    : value.filter((each) => each !== months),
                            )
                        }
                    />
                    <FieldLabel
                        htmlFor={`plan-${months}`}
                        className="font-medium"
                    >
                        {t('prices.months', {
                            count: months,
                            formatted: formatNumber(months, i18n.language),
                        })}
                    </FieldLabel>
                </Field>
            ))}
            <p className="text-xs text-muted-foreground">
                {t('prices.plan_months_hint')}
            </p>
            {error !== undefined && <FormMessage>{error}</FormMessage>}
        </FieldSet>
    );
}
