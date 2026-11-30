import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { FormMessage } from '@/components/form-message';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { formatAmountInput } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { BundleRow, BundlesPanel } from '../types';
import { usePriceQuote } from '../use-price-quote';
import { BundleActiveSwitch } from './bundle-active-switch';
import { BundleImages } from './bundle-images';
import { BundlePrice, type BundleQuote } from './bundle-price';
import { BundleProducts } from './bundle-products';
import { StopBundleDialog } from './stop-bundle-dialog';

/**
 * «باقة جديدة» / «تعديل باقة» (MW-2.4 4119:27082, 4133:44307): the name, 2 to 5 of the store's products, the
 * merchant's bundle price with the customer's price, plan and saving from the server, and whether it shows in
 * «العروض». A new price applies to new orders only; an active bundle can be stopped from here.
 */
export function BundleFormSheet({
    bundle,
    panel,
    onClose,
}: {
    bundle: BundleRow | null;
    panel: BundlesPanel;
    onClose: () => void;
}) {
    const { t } = useTranslation('products');
    const [stopping, setStopping] = useState(false);
    const form = useForm<{
        name: string;
        products: string[];
        price: string;
        active: boolean;
        images: File[];
    }>({
        images: [],
        name: bundle?.name ?? '',
        products: bundle?.products.map((product) => product.public_id) ?? [],
        price: formatAmountInput(bundle?.price ?? null),
        active:
            bundle === null
                ? panel.active < panel.max
                : bundle.status === 'active',
    });
    const preview = usePriceQuote<
        Record<string, string | string[]>,
        BundleQuote
    >(
        merchant.bundles.quote.url(),
        bundle === null ? null : { ...bundle.quote, saving: null },
    );
    const ask = (products: string[], price: string) =>
        preview.ask(
            products.length === 0 || price === '' ? null : { products, price },
        );
    const submit = () => {
        const options = {
            preserveScroll: true,
            preserveState: true,
            onSuccess: onClose,
        };

        if (bundle === null) {
            form.post(merchant.bundles.store.url(), {
                ...options,
                forceFormData: true,
            });

            return;
        }

        form.transform((data) => ({
            name: data.name,
            products: data.products,
            price: data.price,
            active: data.active,
        }));
        form.put(merchant.bundles.update.url(bundle.public_id), options);
    };

    return (
        <DetailSheet
            title={t(
                bundle === null ? 'bundles.new_title' : 'bundles.edit_title',
            )}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            <BundleImages
                bundle={bundle}
                onFiles={(images) => form.setData('images', images)}
            />
            <Field invalid={form.errors.name !== undefined} required>
                <FieldLabel htmlFor="bundle-name">
                    {t('bundles.name')}
                </FieldLabel>
                <Input
                    id="bundle-name"
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.currentTarget.value)
                    }
                />
                {form.errors.name !== undefined && (
                    <FieldError>{form.errors.name}</FieldError>
                )}
            </Field>
            <BundleProducts
                selected={form.data.products}
                candidates={panel.candidates}
                error={form.errors.products}
                onChange={(products) => {
                    form.setData('products', products);
                    ask(products, form.data.price);
                }}
            />
            <BundlePrice
                value={form.data.price}
                quote={preview.quote}
                error={form.errors.price}
                onChange={(price) => {
                    form.setData('price', price);
                    ask(form.data.products, price);
                }}
            />
            <BundleActiveSwitch
                checked={form.data.active}
                position={
                    bundle?.status === 'active'
                        ? panel.active
                        : panel.active + 1
                }
                max={panel.max}
                onChange={(active) => form.setData('active', active)}
            />
            {(form.errors as Record<string, string | undefined>).general !==
                undefined && (
                <FormMessage>
                    {
                        (form.errors as Record<string, string | undefined>)
                            .general
                    }
                </FormMessage>
            )}
            <Button
                size="xl"
                className="w-full"
                loading={form.processing}
                onClick={submit}
            >
                {t(bundle === null ? 'bundles.publish' : 'bundles.save')}
            </Button>
            {bundle !== null && bundle.status !== 'stopped' && (
                <Button
                    variant="ghost"
                    className="self-center text-destructive-subtle-foreground"
                    onClick={() => setStopping(true)}
                >
                    {t('bundles.stop')}
                </Button>
            )}
            {stopping && bundle !== null && (
                <StopBundleDialog
                    bundle={bundle}
                    panel={panel}
                    onClose={() => setStopping(false)}
                    onStopped={onClose}
                />
            )}
        </DetailSheet>
    );
}
