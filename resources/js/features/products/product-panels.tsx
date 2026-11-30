import { ExtraPricesSheet } from './edit/extra-prices-sheet';
import { OptionsSheet } from './edit/options-sheet';
import { ProductEditSheet } from './edit/product-edit-sheet';
import { QuickEditSheet } from './quick-edit/quick-edit-sheet';
import type { ProductsPageProps } from './types';
import type { useProductsUrl } from './use-products-url';

/**
 * The product's open panel (from the URL): «تعديل سريع» (MW-2.0), «تعديل منتج», «أسعار إضافية» and «الخيارات
 * والمخزون» (MW-2.1), for staff who edit products only. Each is keyed by the product so a reload shows fresh values.
 */
export function ProductPanels({
    page,
    url,
    focusField,
}: {
    page: ProductsPageProps;
    url: ReturnType<typeof useProductsUrl>;
    /** The price field to focus when the panel opens from the list's «تعديل السعر». */
    focusField: string | null;
}) {
    const product = page.product;

    if (product === null || url.panel === null || !page.can.manage) {
        return null;
    }

    const key = `${url.panel}:${product.public_id}`;

    switch (url.panel) {
        case 'quick':
            return (
                <QuickEditSheet
                    key={key}
                    focusField={focusField}
                    product={product}
                    onClose={url.closeProduct}
                    branches={page.branches}
                    branch={page.filters.branch}
                    categories={page.categories}
                    onFull={() => url.switchPanel('edit')}
                />
            );
        case 'edit':
            return (
                <ProductEditSheet
                    key={key}
                    focusField={focusField}
                    product={product}
                    onClose={url.closeProduct}
                    categories={page.categories}
                    onPanel={url.switchPanel}
                />
            );
        case 'prices':
            return (
                <ExtraPricesSheet
                    key={key}
                    focusField={focusField}
                    product={product}
                    onClose={url.closeProduct}
                    category={
                        page.categories.find(
                            (category) =>
                                category.public_id === product.category,
                        ) ?? null
                    }
                    offeredMonths={page.offered_months}
                    onBack={() => url.switchPanel('edit')}
                />
            );
        case 'options':
            return (
                <OptionsSheet
                    key={key}
                    product={product}
                    onClose={url.closeProduct}
                    onBack={() => url.switchPanel('edit')}
                />
            );
    }
}
