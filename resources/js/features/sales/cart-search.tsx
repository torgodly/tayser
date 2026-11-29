import { PlusSignIcon, Search01Icon } from '@hugeicons/core-free-icons';
import { router, usePage } from '@inertiajs/react';
import { useEffect, useState, type KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import { Spinner } from '@/components/ui/spinner';

import type { CatalogItem, SalesPageProps } from './types';

const SEARCH_DELAY_MS = 300;

/**
 * The cart's search (MW-1.2 «بيع جديد · السلة»): by name or SKU; a barcode reader types the SKU and presses Enter,
 * which adds the single match at once. Only installment-eligible products in the branch's stock are found.
 */
export function CartSearch({ onAdd }: { onAdd: (item: CatalogItem) => void }) {
    const { t } = useTranslation('sales');
    const { catalog } = usePage<SalesPageProps>().props;
    const [term, setTerm] = useState('');
    const [searching, setSearching] = useState(false);
    const [failed, setFailed] = useState(false);
    const results = term.trim() === '' ? [] : (catalog ?? []);

    useEffect(() => {
        if (term.trim() === '') {
            return;
        }

        const timer = window.setTimeout(() => {
            router.reload({
                only: ['catalog'],
                data: { q: term.trim() },
                onStart: () => setSearching(true),
                onFinish: () => setSearching(false),
                onSuccess: () => setFailed(false),
                onHttpException: () => {
                    setFailed(true);

                    return false;
                },
            });
        }, SEARCH_DELAY_MS);

        return () => window.clearTimeout(timer);
    }, [term]);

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
            <InputGroup className="h-11 rounded-2xl border-transparent bg-subtle">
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
                />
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
                <ul
                    aria-label={t('cart.results')}
                    className="flex flex-col overflow-hidden rounded-xl border border-shell-card-border"
                >
                    {results.map((item) => (
                        <li
                            key={item.public_id}
                            className="border-b border-border-subtle last:border-b-0"
                        >
                            <button
                                type="button"
                                onClick={() => add(item)}
                                aria-label={t('cart.add', { name: item.name })}
                                className="flex w-full items-center gap-3 px-3.5 py-2.5 text-start outline-none hover:bg-hover focus-visible:shadow-focus"
                            >
                                <span className="flex min-w-0 flex-1 flex-col">
                                    <bdi className="truncate text-sm font-bold text-foreground">
                                        {[item.name, item.options]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </bdi>
                                    <span className="text-xs text-muted-foreground">
                                        {t('cart.eligible', {
                                            count: item.available,
                                        })}
                                    </span>
                                </span>
                                <MoneyText
                                    dirham={item.unit_amount}
                                    className="text-sm font-medium"
                                />
                                <Icon
                                    icon={PlusSignIcon}
                                    size="sm"
                                    className="text-icon-brand"
                                />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
