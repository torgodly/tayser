import { router, usePage } from '@inertiajs/react';

import merchant from '@/routes/merchant';

export type ProductPanel = 'quick' | 'edit' | 'prices' | 'options';

const PANELS: ProductPanel[] = ['quick', 'edit', 'prices', 'options'];

/**
 * The MW-2 panels live in the URL next to the filters, so a refresh or the back button keeps them: a product's panel
 * (`?product=…&panel=quick|edit|prices|options`), the pre-publish review (`?review=`) and an import (`?import=`).
 * Opening one reloads only its prop.
 */
export function useProductsUrl() {
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;
    const panel = params.get('panel');

    const visit = (
        changes: Record<string, string | null>,
        only: string[],
        replace = false,
    ) => {
        const next: Record<string, string> = {};

        for (const [key, value] of [
            ...params.entries(),
            ...Object.entries(changes),
        ]) {
            if (value === null) {
                delete next[key];
            } else {
                next[key] = value;
            }
        }

        router.get(merchant.products.url(), next, {
            only,
            preserveState: true,
            preserveScroll: true,
            replace,
        });
    };

    return {
        panel: PANELS.find((name) => name === panel) ?? null,
        openProduct: (publicId: string, name: ProductPanel) =>
            visit({ product: publicId, panel: name }, ['product']),
        switchPanel: (name: ProductPanel) =>
            visit({ panel: name }, ['product'], true),
        closeProduct: () => visit({ product: null, panel: null }, ['product']),
        closeReview: () => visit({ review: null }, ['review']),
        openImport: (publicId: string) =>
            visit({ import: publicId }, ['import']),
        closeImport: () =>
            visit({ import: null }, ['import', 'products', 'counts']),
        setTab: (tab: string) =>
            visit(
                { tab: tab === 'all' ? null : tab, page: null, stock: null },
                ['products', 'filters'],
            ),
    };
}
