import { Cancel01Icon, Search01Icon } from '@hugeicons/core-free-icons';
import { usePage } from '@inertiajs/react';
import { useState, type KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { IconButton } from '@/components/icon-button';
import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import { Spinner } from '@/components/ui/spinner';

import { CartSearchResults } from './cart-search-results';
import type { CatalogItem, SalesPageProps } from './types';
import { useCatalogSearch } from './use-catalog-search';

/**
 * The cart's search (MW-1.2 «بيع جديد · السلة»): by name or SKU; a barcode reader types the SKU and presses Enter,
 * which adds the single match at once. Only installment-eligible products in the branch's stock are found.
 */
export function CartSearch({ onAdd }: { onAdd: (item: CatalogItem) => void }) {
    const { t } = useTranslation('sales');
    const { catalog } = usePage<SalesPageProps>().props;
    const [term, setTerm] = useState('');
    const { searching, failed } = useCatalogSearch(term);
    const results = term.trim() === '' ? [] : (catalog ?? []);

    const add = (item: CatalogItem) => {
        onAdd(item);
        setTerm('');
    };
    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        const only = results.length === 1 ? results[0] : undefined;

        if (event.key === 'Enter' && only !== undefined) {
            event.preventDefault();
            add(only);
        }
    };

    return (
        <div className="flex flex-col gap-2">
            <InputGroup className="h-12 rounded-full border-transparent bg-subtle ps-4">
                <InputGroupAddon>
                    {searching ? (
                        <Spinner size="sm" />
                    ) : (
                        <Icon icon={Search01Icon} />
                    )}
                </InputGroupAddon>
                <InputGroupInput
                    type="search"
                    autoFocus
                    aria-label={t('cart.search')}
                    placeholder={t('cart.search')}
                    value={term}
                    onChange={(event) => setTerm(event.target.value)}
                    onKeyDown={onKeyDown}
                    className="appearance-none [&::-webkit-search-cancel-button]:hidden"
                />
                {term !== '' && (
                    <InputGroupAddon align="inline-end">
                        <IconButton
                            icon={Cancel01Icon}
                            variant="ghost"
                            size="sm"
                            label={t('cart.clear')}
                            onClick={() => setTerm('')}
                        />
                    </InputGroupAddon>
                )}
            </InputGroup>
            {failed && (
                <p
                    role="alert"
                    className="text-xs text-destructive-subtle-foreground"
                >
                    {t('cart.search_error')}
                </p>
            )}
            {term.trim() !== '' &&
                !searching &&
                !failed &&
                results.length === 0 &&
                catalog !== undefined && (
                    <p className="text-xs text-muted-foreground">
                        {t('cart.no_results')}
                    </p>
                )}
            {results.length > 0 && (
                <CartSearchResults results={results} onAdd={add} />
            )}
        </div>
    );
}
