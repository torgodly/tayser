import { PlusSignIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { Icon } from '@/components/ui/icon';

import type { CatalogItem } from './types';

/** The cart search's matches: name and options, «مؤهل للتقسيط · المخزون N», the installment price and «+». */
export function CartSearchResults({
    results,
    onAdd,
}: {
    results: CatalogItem[];
    onAdd: (item: CatalogItem) => void;
}) {
    const { t } = useTranslation('sales');

    return (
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
                        onClick={() => onAdd(item)}
                        aria-label={t('cart.add', { name: item.name })}
                        className="flex w-full items-center gap-3 px-3.5 py-2.5 text-start outline-none hover:bg-hover focus-visible:shadow-focus"
                    >
                        <span className="flex min-w-0 flex-1 flex-col">
                            <bdi className="truncate text-sm font-medium text-foreground">
                                {[item.name, item.options]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </bdi>
                            <span className="text-xs text-muted-foreground">
                                {t('cart.eligible', { count: item.available })}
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
    );
}
