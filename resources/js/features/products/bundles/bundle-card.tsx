import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { Badge } from '@/components/ui/badge';
import { formatDate, formatMoney } from '@/lib/format';

import { ProductThumb } from '../product-thumb';
import type { BundleRow } from '../types';

/**
 * A bundle card (MW-2.4 4133:42701): radius 16, the name, its products joined with «+», the merchant's price, and the
 * status: active with what the customer pays, stopped on a date, or auto-stopped with the product that stopped it (sold
 * out, archived, hidden or a draft); the bundle's own image (else its first product's), 70 px, at the inline end. Pressing it opens the bundle's form.
 */
export function BundleCard({
    bundle,
    onOpen,
}: {
    bundle: BundleRow;
    onOpen: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const customer = bundle.quote.installment_price ?? bundle.quote.cash_price;
    const status =
        bundle.status === 'active'
            ? t('bundles.status_active', {
                  price:
                      customer === null
                          ? ''
                          : formatMoney(customer, i18n.language),
              })
            : bundle.status === 'auto_stopped'
              ? t(`bundles.status_auto_${bundle.stop_reason ?? 'sold_out'}`, {
                    product: bundle.sold_out ?? '',
                })
              : t('bundles.status_stopped', {
                    date:
                        bundle.stopped_at === null
                            ? ''
                            : formatDate(bundle.stopped_at, i18n.language, {
                                  day: 'numeric',
                                  month: 'long',
                              }),
                });

    return (
        <button
            type="button"
            onClick={onOpen}
            className="flex w-full items-center gap-3 rounded-2xl border border-border p-3 text-start outline-none hover:bg-hover focus-visible:shadow-focus"
        >
            <span className="flex min-w-0 flex-1 flex-col items-start gap-1">
                <span className="w-full truncate text-sm font-bold text-foreground">
                    {bundle.name}
                </span>
                <span className="w-full truncate text-xs text-muted-foreground">
                    {bundle.products.map((product) => product.name).join(' + ')}
                </span>
                <MoneyText
                    dirham={bundle.price}
                    className="text-base font-bold text-foreground"
                />
                <Badge
                    tone={
                        bundle.status === 'auto_stopped' ? 'danger' : 'success'
                    }
                    className="font-bold"
                >
                    {status}
                </Badge>
            </span>
            <ProductThumb src={bundle.image} className="size-17.5 rounded-xl" />
        </button>
    );
}
