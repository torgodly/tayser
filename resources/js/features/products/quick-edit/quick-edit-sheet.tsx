import { useForm } from '@inertiajs/react';
import { PencilEdit01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { FormMessage } from '@/components/form-message';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatAmountInput } from '@/lib/format';
import merchant from '@/routes/merchant';

import { isLargePriceRefusal, toDirham, usePriceNotice } from '../price-notice';
import type { CategoryOption, NamedRef, ProductDetails } from '../types';
import { QuickEditHeader } from './quick-edit-header';
import { QuickEditLine } from './quick-edit-line';

/** The id of a variant's price field in «تعديل سريع». */
function quickPriceId(variant: string): string {
    return `quick-price-${variant}`;
}

/**
 * «تعديل سريع» (MW-2.0 4119:25763 / 4119:25921): each variant's price and its quantity at one branch (the staff
 * member's own, or the branch the owner filters by, else the first), without leaving the table; «تعديل كامل للمنتج»
 * opens MW-2.1. A price moved above 30% closes the sheet and the list asks to confirm it (4103:43087).
 */
export function QuickEditSheet({
    product,
    branches,
    branch,
    categories,
    focusField = null,
    onClose,
    onFull,
}: {
    product: ProductDetails;
    branches: NamedRef[];
    branch: string | null;
    categories: CategoryOption[];
    /** The price field to focus on open (back from the list's «تعديل السعر»), else the title. */
    focusField?: string | null;
    onClose: () => void;
    onFull: () => void;
}) {
    const { t } = useTranslation('products');
    const announce = usePriceNotice();
    const branchId = branch ?? branches[0]?.public_id ?? null;
    const cashOnly =
        categories.find((category) => category.public_id === product.category)
            ?.installments_allowed === false;
    const stockOf = (index: number) =>
        product.variants[index]?.stocks.find(
            (line) => line.branch.public_id === branchId,
        );
    const priceOf = (index: number) => {
        const variant = product.variants[index];

        return (cashOnly ? variant?.cash_price : variant?.price) ?? null;
    };
    const form = useForm({
        branch: branchId,
        variants: product.variants.map((variant, index) => ({
            public_id: variant.public_id,
            price: formatAmountInput(priceOf(index)),
            quantity: stockOf(index)?.quantity ?? 0,
        })),
    });
    const changed = form.data.variants.findIndex(
        (line, index) => toDirham(line.price) !== priceOf(index),
    );
    const url = merchant.products.quick.update.url(product.public_id);
    const save = () =>
        form.put(url, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                if (changed !== -1) {
                    announce({ kind: 'updated', name: product.name });
                }

                onClose();
            },
            onError: (errors) => {
                if (isLargePriceRefusal(errors)) {
                    announce({
                        kind: 'check',
                        check: {
                            publicId: product.public_id,
                            name: product.name,
                            price:
                                toDirham(
                                    form.data.variants[Math.max(changed, 0)]
                                        ?.price ?? '',
                                ) ?? 0,
                            previous: priceOf(Math.max(changed, 0)) ?? 0,
                            panel: 'quick',
                            field: quickPriceId(
                                form.data.variants[Math.max(changed, 0)]
                                    ?.public_id ?? '',
                            ),
                            url,
                            data: form.data,
                        },
                    });
                    onClose();
                }
            },
        });
    const update = (
        index: number,
        changes: Partial<(typeof form.data.variants)[number]>,
    ) =>
        form.setData(
            'variants',
            form.data.variants.map((line, at) =>
                at === index ? { ...line, ...changes } : line,
            ),
        );

    return (
        <DetailSheet
            title={t('quick.title')}
            variant="flow"
            focusTitle
            open
            onOpenChange={(open) => !open && onClose()}
        >
            <QuickEditHeader
                product={product}
                cashOnly={cashOnly}
                onEdit={onFull}
            />
            <div className="flex items-center justify-between">
                <h3 className="text-sm font-bold text-foreground">
                    {t('quick.options')}
                </h3>
                <p className="text-xs text-muted-foreground">
                    {t('quick.price_and_stock', {
                        branch:
                            branches.find((each) => each.public_id === branchId)
                                ?.name ?? '',
                    })}
                </p>
            </div>
            <ul className="flex flex-col gap-3">
                {form.data.variants.map((line, index) => (
                    <QuickEditLine
                        key={line.public_id}
                        id={quickPriceId(line.public_id)}
                        focusPrice={focusField === quickPriceId(line.public_id)}
                        label={product.variants[index]?.label || product.name}
                        price={line.price}
                        quantity={line.quantity}
                        reserved={stockOf(index)?.reserved ?? 0}
                        canStock={
                            stockOf(index)?.can_manage ?? branches.length > 0
                        }
                        onPrice={(price) => update(index, { price })}
                        onQuantity={(quantity) => update(index, { quantity })}
                    />
                ))}
            </ul>
            {Object.entries(form.errors)
                .filter(([key]) => key !== 'large_price_change')
                .map(([key, message]) => (
                    <FormMessage key={key}>{message}</FormMessage>
                ))}
            <Button
                size="xl"
                className="h-12 w-full rounded-lg text-sm font-bold"
                loading={form.processing}
                onClick={save}
            >
                {t('quick.save')}
            </Button>
            <Button
                variant="link"
                className="self-center text-xs font-medium"
                onClick={onFull}
            >
                {t('quick.full_edit')}
                <Icon icon={PencilEdit01Icon} size="sm" />
            </Button>
        </DetailSheet>
    );
}
