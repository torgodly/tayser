import { ArrowRight01Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { Tag } from '@/components/ui/tag';

import type { ProductDetails } from '../types';
import type { ProductPanel } from '../use-products-url';
import { StockTable } from './stock-table';

/**
 * «المخزون حسب الفرع · يتحدّث فوراً» for one variant at a time (chips when the product has several), then the ways
 * into «أسعار إضافية» and «الخيارات والمخزون».
 */
export function EditStockSection({
    product,
    quantities,
    onQuantity,
    onPanel,
}: {
    product: ProductDetails;
    quantities: Record<string, Record<string, number>>;
    onQuantity: (variant: string, branch: string, quantity: number) => void;
    onPanel: (panel: ProductPanel) => void;
}) {
    const { t } = useTranslation('products');
    const [variantId, setVariantId] = useState(
        product.variants[0]?.public_id ?? '',
    );
    const variant = product.variants.find(
        (each) => each.public_id === variantId,
    );

    return (
        <section
            aria-labelledby="stock-heading"
            className="flex flex-col gap-3"
        >
            <h3
                id="stock-heading"
                className="text-base font-bold text-foreground"
            >
                {t('edit.stock_title')}
            </h3>
            {product.variants.length > 1 && (
                <div className="flex flex-wrap gap-2">
                    {product.variants.map((each) => (
                        <Tag
                            key={each.public_id}
                            size="sm"
                            pressed={each.public_id === variantId}
                            onPressedChange={() => setVariantId(each.public_id)}
                        >
                            {each.label}
                        </Tag>
                    ))}
                </div>
            )}
            {variant !== undefined && (
                <StockTable
                    lines={variant.stocks}
                    quantities={quantities[variant.public_id] ?? {}}
                    onQuantity={(branch, quantity) =>
                        onQuantity(variant.public_id, branch, quantity)
                    }
                />
            )}
            <div className="flex flex-col">
                {(['prices', 'options'] as const).map((panel) => (
                    <Button
                        key={panel}
                        variant="ghost"
                        className="justify-between"
                        onClick={() => onPanel(panel)}
                    >
                        {t(`edit.open_${panel}`)}
                        <Icon icon={ArrowRight01Icon} />
                    </Button>
                ))}
            </div>
        </section>
    );
}
