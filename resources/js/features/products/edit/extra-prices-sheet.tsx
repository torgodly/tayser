import { useForm } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { Button } from '@/components/ui/button';
import { formatAmountInput, formatMoney } from '@/lib/format';
import merchant from '@/routes/merchant';

import { MoneyField } from '../money-field';
import { isLargePriceRefusal, toDirham, usePriceNotice } from '../price-notice';
import type { CategoryOption, CustomerQuote, ProductDetails } from '../types';
import { usePriceQuote } from '../use-price-quote';
import { PlanMonthsField } from './plan-months-field';

type Prices = {
    cash_price: string;
    compare_at: string;
    cost: string;
    delivery_fee: string;
};

/**
 * «أسعار إضافية» (MW-2.1 4119:26168): the cash price (with what the customer pays once cash is on, from the server's
 * pricing), the compare-at price shown struck through, the cost price (accounting only, never shown to customers),
 * the delivery fee (empty = free) and the plan lengths this product allows.
 */
export function ExtraPricesSheet({
    product,
    category,
    offeredMonths,
    focusField = null,
    onClose,
    onBack,
}: {
    product: ProductDetails;
    /** The price field to focus on open (back from the list's «تعديل السعر»). */
    focusField?: string | null;
    category: CategoryOption | null;
    offeredMonths: number[];
    onClose: () => void;
    onBack: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const form = useForm({
        cash_price: formatAmountInput(product.prices.cash),
        compare_at: formatAmountInput(product.prices.compare_at),
        cost: formatAmountInput(product.prices.cost),
        delivery_fee: formatAmountInput(product.prices.delivery_fee),
        plan_months: product.allowed_plan_months,
    });
    const announce = usePriceNotice();
    const url = merchant.products.update.url(product.public_id);
    const preview = usePriceQuote<Record<string, string | null>, CustomerQuote>(
        merchant.products.quote.url(),
        product.variants[0]?.quote ?? null,
    );
    const set = (key: keyof Prices, value: string) => {
        form.setData(key, value);

        if (key === 'cash_price') {
            preview.ask(
                value === ''
                    ? null
                    : {
                          category: product.category,
                          price: null,
                          cash_price: value,
                      },
            );
        }
    };
    const save = () => {
        const blank = (value: string) => (value === '' ? null : value);
        const data = {
            ...form.data,
            cash_price: blank(form.data.cash_price),
            compare_at: blank(form.data.compare_at),
            cost: blank(form.data.cost),
            delivery_fee: blank(form.data.delivery_fee),
        };
        const cashChanged =
            toDirham(form.data.cash_price) !== product.prices.cash;
        form.transform(() => data);
        form.put(url, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                if (cashChanged) {
                    announce({ kind: 'updated', name: product.name });
                }

                onBack();
            },
            onError: (errors) => {
                if (isLargePriceRefusal(errors)) {
                    announce({
                        kind: 'check',
                        check: {
                            publicId: product.public_id,
                            name: product.name,
                            price: toDirham(form.data.cash_price) ?? 0,
                            previous: product.prices.cash ?? 0,
                            panel: 'prices',
                            field: 'price-cash_price',
                            url,
                            data,
                        },
                    });
                    onClose();
                }
            },
        });
    };
    const cash = preview.quote?.cash_price;
    const fields: { key: keyof Prices; hint: string; placeholder?: string }[] =
        [
            {
                key: 'cash_price',
                hint:
                    cash === null || cash === undefined
                        ? t('prices.cash_hint_off')
                        : t('prices.cash_hint', {
                              price: formatMoney(cash, i18n.language),
                          }),
            },
            { key: 'compare_at', hint: t('prices.compare_at_hint') },
            { key: 'cost', hint: t('prices.cost_hint') },
            {
                key: 'delivery_fee',
                hint: t('prices.delivery_fee_hint'),
                placeholder: t('prices.free'),
            },
        ];

    return (
        <DetailSheet
            title={t('prices.title')}
            focusTitle={focusField !== null}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            {fields.map((field) => (
                <MoneyField
                    key={field.key}
                    id={`price-${field.key}`}
                    stepFocus={focusField === `price-${field.key}`}
                    label={t(`prices.${field.key}`)}
                    hint={field.hint}
                    placeholder={field.placeholder}
                    value={form.data[field.key]}
                    error={form.errors[field.key]}
                    onChange={(value) => set(field.key, value)}
                />
            ))}
            {category?.installments_allowed !== false && (
                <PlanMonthsField
                    offered={offeredMonths}
                    value={form.data.plan_months}
                    error={form.errors.plan_months}
                    onChange={(months) => form.setData('plan_months', months)}
                />
            )}
            <Button
                size="xl"
                className="w-full"
                loading={form.processing}
                onClick={save}
            >
                {t('prices.save')}
            </Button>
        </DetailSheet>
    );
}
