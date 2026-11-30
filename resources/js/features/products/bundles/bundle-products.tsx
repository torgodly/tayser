import {
    ArrowRight01Icon,
    Cancel01Icon,
    Store01Icon,
    TaskAdd01Icon,
} from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { FormMessage } from '@/components/form-message';
import { Icon } from '@/components/ui/icon';
import { formatMoney } from '@/lib/format';

import type { BundleProduct } from '../types';
import { BundleProductPicker } from './bundle-product-picker';

const MAX = 5;

/**
 * The bundle's products (MW-2.4 4119:27082): a Background/Subtle list, radius 16; each product with the merchant's
 * price and «قطعة واحدة», removable; «+ إضافة منتج · من 2 إلى 5 منتجات» opens the picker.
 */
export function BundleProducts({
    selected,
    candidates,
    error,
    onChange,
}: {
    selected: string[];
    candidates: BundleProduct[];
    error?: string;
    onChange: (products: string[]) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const [picking, setPicking] = useState(false);
    const products = selected
        .map((id) => candidates.find((product) => product.public_id === id))
        .filter((product) => product !== undefined);
    const row =
        'flex items-center gap-3 border-b border-border-subtle px-4 py-3.5 last:border-b-0';

    return (
        <section
            aria-label={t('bundles.products')}
            className="flex flex-col gap-2"
        >
            <ul className="flex flex-col rounded-2xl bg-subtle">
                {products.map((product) => (
                    <li key={product.public_id} className={row}>
                        <Icon
                            icon={Store01Icon}
                            className="text-icon-secondary"
                        />
                        <span className="flex flex-1 flex-col gap-0.5">
                            <span className="text-base font-bold text-foreground">
                                {product.name}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {t('bundles.item_line', {
                                    price:
                                        product.price === null
                                            ? ''
                                            : formatMoney(
                                                  product.price,
                                                  i18n.language,
                                              ),
                                })}
                            </span>
                        </span>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            aria-label={t('bundles.remove_product', {
                                name: product.name,
                            })}
                            onClick={() =>
                                onChange(
                                    selected.filter(
                                        (id) => id !== product.public_id,
                                    ),
                                )
                            }
                        >
                            <Icon icon={Cancel01Icon} />
                        </Button>
                    </li>
                ))}
                {selected.length < MAX && (
                    <li className={row}>
                        <button
                            type="button"
                            onClick={() => setPicking(true)}
                            className="flex flex-1 items-center gap-3 rounded-xs text-start outline-none focus-visible:shadow-focus"
                        >
                            <Icon
                                icon={TaskAdd01Icon}
                                className="text-icon-secondary"
                            />
                            <span className="flex flex-1 flex-col gap-0.5">
                                <span className="text-base font-bold text-foreground">
                                    {t('bundles.add_product')}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {t('bundles.add_product_hint')}
                                </span>
                            </span>
                            <Icon
                                icon={ArrowRight01Icon}
                                className="text-icon-tertiary"
                            />
                        </button>
                    </li>
                )}
            </ul>
            {error !== undefined && <FormMessage>{error}</FormMessage>}
            {picking && (
                <BundleProductPicker
                    candidates={candidates.filter(
                        (product) => !selected.includes(product.public_id),
                    )}
                    remaining={MAX - selected.length}
                    onPick={(ids) => {
                        onChange([...selected, ...ids]);
                        setPicking(false);
                    }}
                    onClose={() => setPicking(false)}
                />
            )}
        </section>
    );
}
