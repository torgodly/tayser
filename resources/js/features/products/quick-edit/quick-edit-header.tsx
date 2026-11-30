import { PencilEdit01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { formatAmount } from '@/lib/format';

import { ProductThumb } from '../product-thumb';
import type { ProductDetails } from '../types';

/**
 * The quick edit's product card (4119:25921): the 76 px framed image at the inline start, then the pencil «Edit tag»
 * (opens the full edit), the name, «4,500» Heading/SM with «د.ل» Body/SM/Bold and the struck compare-at «5,100», and
 * «3 خيارات · منشور» Body/SM/Medium Text/Brand.
 */
export function QuickEditHeader({
    product,
    cashOnly,
    onEdit,
}: {
    product: ProductDetails;
    cashOnly: boolean;
    onEdit: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const price = cashOnly ? product.prices.cash : product.prices.installment;
    const whole = (dirham: number) =>
        formatAmount(dirham, i18n.language, {
            decimals: dirham % 1000 === 0 ? 0 : 2,
        });

    return (
        <div className="flex items-center gap-3">
            <ProductThumb
                src={product.images[0]?.url ?? null}
                className="size-19 rounded-lg border border-border p-1"
            />
            <div className="flex min-w-0 flex-1 flex-col items-start gap-0.5">
                <button
                    type="button"
                    onClick={onEdit}
                    aria-label={t('quick.full_edit')}
                    className="flex h-4.5 items-center rounded-full bg-subtle px-2 text-icon-secondary outline-none hover:bg-hover focus-visible:shadow-focus"
                >
                    <Icon icon={PencilEdit01Icon} size="xs" />
                </button>
                <p
                    className="w-full truncate text-sm font-bold text-foreground"
                    title={product.name}
                >
                    {product.name}
                </p>
                {price !== null && (
                    <p className="flex items-baseline gap-1.5 text-foreground">
                        <bdi className="text-lg font-bold">{whole(price)}</bdi>
                        <span className="text-xs font-bold">
                            {t('currency')}
                        </span>
                        {product.prices.compare_at !== null && (
                            <s className="text-xs text-muted-foreground">
                                <bdi>{whole(product.prices.compare_at)}</bdi>
                            </s>
                        )}
                    </p>
                )}
                <p className="text-xs font-medium text-brand-subtle-foreground">
                    {[
                        t('quick.variants', { count: product.variants.length }),
                        t(`status.${product.status}`),
                    ].join(' · ')}
                </p>
            </div>
        </div>
    );
}
