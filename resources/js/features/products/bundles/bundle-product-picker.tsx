import { Search01Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { ResultDialog } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';

import { formatNumber } from '@/lib/format';

import { ProductThumb } from '../product-thumb';
import type { BundleProduct } from '../types';

/**
 * «إضافة منتج» to a bundle (MW-2.4): search the store's products that are not archived and tick up to what is left of
 * 5. A draft, hidden or sold-out product would stop the bundle at once, so it is listed disabled with the reason.
 */
export function BundleProductPicker({
    candidates,
    remaining,
    onPick,
    onClose,
}: {
    candidates: BundleProduct[];
    remaining: number;
    onPick: (publicIds: string[]) => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const [search, setSearch] = useState('');
    const [picked, setPicked] = useState<string[]>([]);
    const shown = candidates.filter((product) =>
        product.name.toLowerCase().includes(search.trim().toLowerCase()),
    );

    return (
        <ResultDialog
            title={t('bundles.picker_title')}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <Button
                    size="xl"
                    disabled={picked.length === 0}
                    onClick={() => onPick(picked)}
                >
                    {t('bundles.picker_add', {
                        count: picked.length,
                        formatted: formatNumber(picked.length, i18n.language),
                    })}
                </Button>
            }
        >
            <InputGroup>
                <InputGroupAddon>
                    <Icon icon={Search01Icon} />
                </InputGroupAddon>
                <InputGroupInput
                    type="search"
                    aria-label={t('bundles.picker_search')}
                    placeholder={t('bundles.picker_search')}
                    value={search}
                    onChange={(event) => setSearch(event.currentTarget.value)}
                />
            </InputGroup>
            <ul className="flex max-h-80 flex-col overflow-y-auto">
                {shown.length === 0 && (
                    <li className="py-6 text-center text-sm text-muted-foreground">
                        {t('bundles.picker_empty')}
                    </li>
                )}
                {shown.map((product) => {
                    const checked = picked.includes(product.public_id);

                    return (
                        <li key={product.public_id}>
                            <label className="flex cursor-pointer items-center gap-3 border-b border-border-subtle py-2.5">
                                <Checkbox
                                    checked={checked}
                                    disabled={
                                        (product.unavailable ?? null) !==
                                            null ||
                                        (!checked && picked.length >= remaining)
                                    }
                                    onCheckedChange={(on) =>
                                        setPicked(
                                            on
                                                ? [...picked, product.public_id]
                                                : picked.filter(
                                                      (id) =>
                                                          id !==
                                                          product.public_id,
                                                  ),
                                        )
                                    }
                                />
                                <ProductThumb src={product.image} />
                                <span className="flex flex-1 flex-col gap-0.5">
                                    <span className="text-sm font-medium text-foreground">
                                        {product.name}
                                    </span>
                                    {(product.unavailable ?? null) !== null && (
                                        <span className="text-xs text-warning-subtle-foreground">
                                            {t(
                                                `bundles.unavailable.${product.unavailable}`,
                                            )}
                                        </span>
                                    )}
                                </span>
                                {product.price !== null && (
                                    <MoneyText
                                        dirham={product.price}
                                        className="text-sm text-muted-foreground"
                                    />
                                )}
                            </label>
                        </li>
                    );
                })}
            </ul>
        </ResultDialog>
    );
}
