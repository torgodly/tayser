import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';

import { ProductThumb } from '../product-thumb';
import type { ProductDetails } from '../types';

/**
 * The quick edit's product card (4119:25763): a 76 px framed image, the name, the merchant's price in Heading/MD with
 * the compare-at price struck through, and «3 خيارات · منشور» in Text/Brand.
 */
export function QuickEditHeader({
    product,
    cashOnly,
}: {
    product: ProductDetails;
    cashOnly: boolean;
}) {
    const { t } = useTranslation('products');
    const price = cashOnly ? product.prices.cash : product.prices.installment;

    return (
        <div className="flex items-center gap-3">
            <ProductThumb
                src={product.images[0]?.url ?? null}
                className="size-19 rounded-lg border border-border p-1"
            />
            <div className="flex min-w-0 flex-1 flex-col gap-0.5">
                <p className="truncate text-sm font-bold text-foreground">
                    {product.name}
                </p>
                {price !== null && (
                    <p className="flex items-baseline gap-2">
                        <MoneyText
                            dirham={price}
                            className="text-lg font-bold text-foreground"
                        />
                        {product.prices.compare_at !== null && (
                            <s className="text-xs text-muted-foreground">
                                <MoneyText dirham={product.prices.compare_at} />
                            </s>
                        )}
                    </p>
                )}
                <p className="text-xs text-brand-subtle-foreground">
                    {[
                        t('quick.variants', { count: product.variants.length }),
                        t(`status.${product.status}`),
                    ].join(' · ')}
                </p>
            </div>
        </div>
    );
}
