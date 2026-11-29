import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { formatAmountInput } from '@/lib/format';
import merchant from '@/routes/merchant';

import { LargePriceAlert } from '../large-price-alert';
import type { CategoryOption, ProductDetails } from '../types';
import type { ProductPanel } from '../use-products-url';
import { ArchiveDialog } from './archive-dialog';
import { EditFooter } from './edit-footer';
import { EditMainFields } from './edit-main-fields';
import { EditStockSection } from './edit-stock-section';
import { ImageList } from './image-list';
import { PublishSwitch } from './publish-switch';

/**
 * «تعديل منتج» (MW-2.1 4103:41129): name, category and price (with the open orders that keep their old price), the
 * stock per branch, publishing, the images, the links to «أسعار إضافية» and «الخيارات والمخزون», who edited it last,
 * and «أرشفة المنتج». A price move above 30% waits for confirmation.
 */
export function ProductEditSheet({
    product,
    categories,
    onClose,
    onPanel,
}: {
    product: ProductDetails;
    categories: CategoryOption[];
    onClose: () => void;
    onPanel: (panel: ProductPanel) => void;
}) {
    const { t } = useTranslation('products');
    const [archiving, setArchiving] = useState(false);
    const cashOnly =
        categories.find((category) => category.public_id === product.category)
            ?.installments_allowed === false;
    const priceKey = cashOnly ? 'cash_price' : 'price';
    const initialPrice = formatAmountInput(
        cashOnly ? product.prices.cash : product.prices.installment,
    );
    const form = useForm({
        name: product.name,
        category: product.category,
        price: initialPrice,
        stock: {} as Record<string, Record<string, number>>,
        confirm_large_price_change: false,
    });
    const warning = (form.errors as Record<string, string | undefined>)
        .large_price_change;
    const save = (confirm: boolean) => {
        form.transform((data) => ({
            name: data.name,
            category: data.category,
            [priceKey]: data.price,
            confirm_large_price_change: confirm,
            stock: Object.entries(data.stock).flatMap(([variant, branches]) =>
                Object.entries(branches).map(([branch, quantity]) => ({
                    variant,
                    branch,
                    quantity,
                    is_available: true,
                })),
            ),
        }));
        form.put(merchant.products.update.url(product.public_id), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: onClose,
        });
    };

    return (
        <DetailSheet
            title={t('edit.title')}
            subtitle={[product.name, product.sku]
                .filter((part) => part !== null)
                .join(' · ')}
            className="max-w-140"
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <EditFooter
                    lastEdited={product.last_edited}
                    processing={form.processing}
                    onSave={() => save(false)}
                    onCancel={onClose}
                    onArchive={
                        product.status === 'archived'
                            ? null
                            : () => setArchiving(true)
                    }
                />
            }
        >
            {warning !== undefined && (
                <LargePriceAlert
                    name={product.name}
                    message={warning}
                    processing={form.processing}
                    onConfirm={() => save(true)}
                    onEdit={() =>
                        document.getElementById('product-price')?.focus()
                    }
                />
            )}
            <EditMainFields
                form={form}
                categories={categories}
                initialPrice={initialPrice}
                initialDirham={
                    cashOnly ? product.prices.cash : product.prices.installment
                }
                openOrders={product.open_orders}
            />
            <EditStockSection
                product={product}
                quantities={form.data.stock}
                onQuantity={(variant, branch, quantity) =>
                    form.setData('stock', {
                        ...form.data.stock,
                        [variant]: {
                            ...form.data.stock[variant],
                            [branch]: quantity,
                        },
                    })
                }
                onPanel={onPanel}
            />
            <PublishSwitch
                product={product}
                onArchive={() => setArchiving(true)}
            />
            <ImageList product={product.public_id} images={product.images} />
            {archiving && (
                <ArchiveDialog
                    product={product}
                    onClose={() => setArchiving(false)}
                />
            )}
        </DetailSheet>
    );
}
