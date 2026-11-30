import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { formatAmountInput } from '@/lib/format';
import merchant from '@/routes/merchant';

import { isLargePriceRefusal, toDirham, usePriceNotice } from '../price-notice';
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
 * and «أرشفة المنتج». A price move above 30% closes the sheet and the list asks to confirm it (4103:43087).
 */
export function ProductEditSheet({
    product,
    categories,
    focusField = null,
    onClose,
    onPanel,
}: {
    product: ProductDetails;
    /** The price field to focus on open (back from the list's «تعديل السعر»). */
    focusField?: string | null;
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
    const announce = usePriceNotice();
    const initialDirham = cashOnly
        ? product.prices.cash
        : product.prices.installment;
    const form = useForm({
        name: product.name,
        category: product.category,
        price: initialPrice,
        stock: {} as Record<string, Record<string, number>>,
    });
    const url = merchant.products.update.url(product.public_id);
    const payload = () => ({
        name: form.data.name,
        category: form.data.category,
        [priceKey]: form.data.price,
        stock: Object.entries(form.data.stock).flatMap(([variant, branches]) =>
            Object.entries(branches).map(([branch, quantity]) => ({
                variant,
                branch,
                quantity,
                is_available: true,
            })),
        ),
    });
    const save = () => {
        const data = payload();
        const priceChanged = toDirham(form.data.price) !== initialDirham;
        form.transform(() => data);
        form.put(url, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                if (priceChanged) {
                    announce({ kind: 'updated', name: form.data.name });
                }

                onClose();
            },
            onError: (errors) => {
                if (isLargePriceRefusal(errors)) {
                    announce({
                        kind: 'check',
                        check: {
                            publicId: product.public_id,
                            name: form.data.name,
                            price: toDirham(form.data.price) ?? 0,
                            previous: initialDirham ?? 0,
                            panel: 'edit',
                            field: 'product-price',
                            url,
                            data,
                        },
                    });
                    onClose();
                }
            },
        });
    };

    return (
        <DetailSheet
            title={t('edit.title')}
            subtitle={[product.name, product.sku]
                .filter((part) => part !== null)
                .join(' · ')}
            className="max-w-140"
            focusTitle={focusField !== null}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <EditFooter
                    lastEdited={product.last_edited}
                    processing={form.processing}
                    onSave={save}
                    onCancel={onClose}
                    onArchive={
                        product.status === 'archived'
                            ? null
                            : () => setArchiving(true)
                    }
                />
            }
        >
            <EditMainFields
                form={form}
                categories={categories}
                initialPrice={initialPrice}
                initialDirham={initialDirham}
                focusPrice={focusField === 'product-price'}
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
