import { useForm } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { Button } from '@/components/ui/button';
import { FormMessage } from '@/components/form-message';
import merchant from '@/routes/merchant';

import type { ProductDetails } from '../types';
import { OptionGroup } from './option-group';
import { SpecsCard } from './specs-card';
import { VariantsCard } from './variants-card';

type Group = { name: string; values: string[]; selected: string[] };

/** Figma's order (4119:25967): colour, then capacity, then any other option. */
function rank(defaults: string[], name: string): number {
    const at = defaults.indexOf(name);

    return at === -1 ? defaults.length : at;
}

/** The option groups the product's variants use; a product without any starts from colour and capacity (4119:25967). */
function groupsOf(product: ProductDetails, defaults: string[]): Group[] {
    const groups = new Map<string, string[]>();

    for (const variant of product.variants) {
        for (const [name, value] of Object.entries(variant.options)) {
            groups.set(name, [
                ...new Set([...(groups.get(name) ?? []), value]),
            ]);
        }
    }

    const names =
        groups.size === 0
            ? defaults
            : [...groups.keys()].sort(
                  (a, b) => rank(defaults, a) - rank(defaults, b),
              );

    return names.map((name) => ({
        name,
        values: groups.get(name) ?? [],
        selected: groups.get(name) ?? [],
    }));
}

/**
 * «الخيارات والمخزون» (MW-2.1 4119:25967): the colour and capacity values (a variant is added for each new
 * combination, at the product's price), every variant with its price, the customer's price and its stock, and the
 * specs.
 */
export function OptionsSheet({
    product,
    onClose,
    onBack,
}: {
    product: ProductDetails;
    onClose: () => void;
    onBack: () => void;
}) {
    const { t } = useTranslation('products');
    const initial = groupsOf(product, [
        t('options.color'),
        t('options.capacity'),
    ]);
    const form = useForm({ groups: initial, specs: product.specs });
    const save = () => {
        form.transform((data) => ({
            options: data.groups
                .filter((group) => group.selected.length > 0)
                .map((group) => ({ name: group.name, values: group.selected })),
            specs: data.specs,
        }));
        form.put(merchant.products.options.update.url(product.public_id), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: onBack,
        });
    };

    return (
        <DetailSheet
            title={t('options.title')}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            {form.data.groups.map((group, index) => (
                <OptionGroup
                    key={group.name}
                    name={group.name}
                    values={group.values}
                    selected={group.selected}
                    locked={initial[index]?.selected ?? []}
                    onChange={(values, selected) =>
                        form.setData(
                            'groups',
                            form.data.groups.map((each, at) =>
                                at === index
                                    ? { ...each, values, selected }
                                    : each,
                            ),
                        )
                    }
                />
            ))}
            <VariantsCard
                product={product.public_id}
                variants={product.variants}
                order={initial.map((group) => group.name)}
            />
            <SpecsCard
                specs={form.data.specs}
                onChange={(specs) => form.setData('specs', specs)}
            />
            {Object.entries(form.errors).map(([key, message]) => (
                <FormMessage key={key}>{message}</FormMessage>
            ))}
            <Button
                size="xl"
                className="w-full"
                loading={form.processing}
                onClick={save}
            >
                {t('options.save')}
            </Button>
        </DetailSheet>
    );
}
