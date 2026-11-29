import { useForm } from '@inertiajs/react';
import { PencilEdit01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { Button } from '@/components/ui/button';
import { FieldError } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import { formatAmountInput } from '@/lib/format';
import merchant from '@/routes/merchant';

import { LargePriceAlert } from '../large-price-alert';
import type { CategoryOption, NamedRef, ProductDetails } from '../types';
import { QuickEditHeader } from './quick-edit-header';
import { QuickEditLine } from './quick-edit-line';

/**
 * «تعديل سريع» (MW-2.0 4119:25763): each variant's price and its quantity at one branch (the staff member's own, or
 * the branch the owner filters by, else the first), without leaving the table; «تعديل كامل للمنتج» opens MW-2.1.
 */
export function QuickEditSheet({
    product,
    branches,
    branch,
    categories,
    onClose,
    onFull,
}: {
    product: ProductDetails;
    branches: NamedRef[];
    branch: string | null;
    categories: CategoryOption[];
    onClose: () => void;
    onFull: () => void;
}) {
    const { t } = useTranslation('products');
    const branchId = branch ?? branches[0]?.public_id ?? null;
    const cashOnly =
        categories.find((category) => category.public_id === product.category)
            ?.installments_allowed === false;
    const stockOf = (index: number) =>
        product.variants[index]?.stocks.find(
            (line) => line.branch.public_id === branchId,
        );
    const form = useForm({
        branch: branchId,
        confirm_large_price_change: false,
        variants: product.variants.map((variant) => ({
            public_id: variant.public_id,
            price: formatAmountInput(
                cashOnly ? variant.cash_price : variant.price,
            ),
            quantity:
                variant.stocks.find(
                    (line) => line.branch.public_id === branchId,
                )?.quantity ?? 0,
        })),
    });
    const warning = (form.errors as Record<string, string | undefined>)
        .large_price_change;
    const save = (confirm: boolean) => {
        form.transform((data) => ({
            ...data,
            confirm_large_price_change: confirm,
        }));
        form.put(merchant.products.quick.update.url(product.public_id), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: onClose,
        });
    };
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
            open
            onOpenChange={(open) => !open && onClose()}
        >
            <QuickEditHeader product={product} cashOnly={cashOnly} />
            {warning !== undefined && (
                <LargePriceAlert
                    name={product.name}
                    message={warning}
                    processing={form.processing}
                    onConfirm={() => save(true)}
                    onEdit={() => undefined}
                />
            )}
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
                    <FieldError key={key}>{message}</FieldError>
                ))}
            <Button
                size="lg"
                className="w-full"
                loading={form.processing}
                onClick={() => save(false)}
            >
                {t('quick.save')}
            </Button>
            <Button variant="link" className="self-center" onClick={onFull}>
                <Icon icon={PencilEdit01Icon} />
                {t('quick.full_edit')}
            </Button>
        </DetailSheet>
    );
}
