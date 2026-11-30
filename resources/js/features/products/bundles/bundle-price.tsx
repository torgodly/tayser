import { CancelCircleIcon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { FormMessage } from '@/components/form-message';
import { Icon } from '@/components/ui/icon';
import { formatMoney, formatNumber } from '@/lib/format';

import { groupedAmount, plainAmount } from '../amount-input';
import type { CustomerQuote } from '../types';

export type BundleQuote = CustomerQuote & { saving: number | null };

/**
 * «سعر الباقة (سعرك)» (MW-2.4 4119:27082): a framed amount field (radius 16, the amount in Heading/LG, «د.ل» in a
 * success tag, a clear button), and «يراه الزبون … · 12 × … شهرياً · وفّر …» from the server's pricing.
 */
export function BundlePrice({
    value,
    quote,
    error,
    onChange,
}: {
    value: string;
    quote: BundleQuote | null;
    error?: string;
    onChange: (value: string) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const [editing, setEditing] = useState(false);
    const money = (dirham: number) => formatMoney(dirham, i18n.language);
    const parts =
        quote?.installment_price === null ||
        quote?.installment_price === undefined
            ? []
            : [
                  t('bundles.customer_sees', {
                      price: money(quote.installment_price),
                  }),
                  ...(quote.plan === null
                      ? []
                      : [
                            t('bundles.plan', {
                                months: formatNumber(
                                    quote.plan.months,
                                    i18n.language,
                                ),
                                monthly: money(quote.plan.monthly_amount),
                            }),
                        ]),
                  ...(quote.saving === null
                      ? []
                      : [t('bundles.saving', { amount: money(quote.saving) })]),
              ];

    return (
        <div className="flex flex-col gap-2">
            <div className="flex flex-col gap-1 rounded-2xl border border-border px-4 py-3 focus-within:border-ring focus-within:shadow-focus">
                <label
                    htmlFor="bundle-price"
                    className="text-xs text-foreground-secondary"
                >
                    {t('bundles.price')}
                </label>
                <div className="flex items-center gap-3">
                    <Badge tone="success" className="font-bold">
                        {t('currency')}
                    </Badge>
                    <input
                        id="bundle-price"
                        dir="ltr"
                        inputMode="decimal"
                        aria-invalid={error !== undefined || undefined}
                        className="min-w-0 flex-1 bg-transparent text-end text-2xl font-bold text-foreground tabular-nums outline-none"
                        value={
                            editing
                                ? value
                                : groupedAmount(value, i18n.language, false)
                        }
                        onFocus={() => setEditing(true)}
                        onBlur={() => setEditing(false)}
                        onChange={(event) =>
                            onChange(plainAmount(event.currentTarget.value))
                        }
                    />
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={t('bundles.clear_price')}
                        onClick={() => onChange('')}
                    >
                        <Icon icon={CancelCircleIcon} />
                    </Button>
                </div>
            </div>
            {parts.length > 0 && (
                <p className="text-xs text-muted-foreground">
                    {parts.join(' · ')}
                </p>
            )}
            {error !== undefined && <FormMessage>{error}</FormMessage>}
        </div>
    );
}
