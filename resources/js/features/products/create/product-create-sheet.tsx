import { useForm } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import merchant from '@/routes/merchant';

import type { CustomerQuote, ProductsPageProps } from '../types';
import { usePriceQuote } from '../use-price-quote';
import { CategoryCheck } from './category-check';
import { CreateFooter } from './create-footer';
import { CreateImages } from './create-images';
import { CreateOptional } from './create-optional';
import { CreateProductFields } from './create-product-fields';
import { CreateStockTable } from './create-stock-table';
import { emptyProductForm, toPayload, type ProductForm } from './product-form';

/**
 * «منتج جديد» (MW-2.2 4103:42271): images, name, category (with its installment condition), brand, the price with the
 * customer's price and installment from the server, the warranty, the quantity per branch, then the optional
 * options, extra prices and details. «نشر المنتج» saves and opens the pre-publish review; «حفظ كمسودة» keeps a draft.
 */
export function ProductCreateSheet({
    page,
    onClose,
}: {
    page: ProductsPageProps;
    onClose: () => void;
}) {
    const { t } = useTranslation('products');
    const form = useForm<ProductForm>(
        emptyProductForm(page.categories[0]?.public_id ?? '', [
            t('options.color'),
            t('options.capacity'),
        ]),
    );
    const category =
        page.categories.find((each) => each.public_id === form.data.category) ??
        null;
    const cashOnly = category?.installments_allowed === false;
    const preview = usePriceQuote<Record<string, string | null>, CustomerQuote>(
        merchant.products.quote.url(),
        null,
    );
    const askQuote = (data: ProductForm) =>
        preview.ask(
            data.category === '' ||
                (data.price === '' && data.cash_price === '')
                ? null
                : {
                      category: data.category,
                      price: data.price === '' ? null : data.price,
                      cash_price:
                          data.cash_price === '' ? null : data.cash_price,
                  },
        );
    const set = <K extends keyof ProductForm>(
        key: K,
        value: ProductForm[K],
    ) => {
        form.setData({ ...form.data, [key]: value });

        if (key === 'price' || key === 'cash_price' || key === 'category') {
            askQuote({ ...form.data, [key]: value });
        }
    };
    const submit = (publish: boolean) => {
        form.transform((data) =>
            toPayload(data, publish, cashOnly, {
                brand: t('create.brand'),
                warranty: t('create.warranty'),
            }),
        );
        form.post(merchant.products.store.url(), {
            forceFormData: true,
            onSuccess: onClose,
        });
    };

    return (
        <DetailSheet
            title={t('create.title')}
            subtitle={t('create.subtitle')}
            className="max-w-140"
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <CreateFooter
                    processing={form.processing}
                    onPublish={() => submit(true)}
                    onDraft={() => submit(false)}
                />
            }
        >
            <CreateImages
                error={form.errors.images}
                onChange={(files) => form.setData('images', files)}
            />
            <CreateProductFields
                form={form}
                categories={page.categories}
                quote={preview.quote}
                check={
                    category === null ? null : (
                        <CategoryCheck
                            category={category}
                            months={page.offered_months}
                        />
                    )
                }
                cashOnly={cashOnly}
                onChange={set}
            />
            {form.data.groups.every((group) => group.selected.length === 0) && (
                <CreateStockTable
                    branches={page.branches}
                    quantities={form.data.stock}
                    onChange={(branch, quantity) =>
                        form.setData('stock', {
                            ...form.data.stock,
                            [branch]: quantity,
                        })
                    }
                />
            )}
            <CreateOptional form={form} cashOnly={cashOnly} onChange={set} />
        </DetailSheet>
    );
}
