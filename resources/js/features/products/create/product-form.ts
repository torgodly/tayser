/** The «منتج جديد» form as typed (MW-2.2): amounts are dinar strings, option groups hold their chosen values. */
export type ProductForm = {
    images: File[];
    name: string;
    category: string;
    brand: string;
    warranty: string;
    price: string;
    cash_price: string;
    compare_at: string;
    cost: string;
    delivery_fee: string;
    description: string;
    stock: Record<string, string>;
    groups: { name: string; values: string[]; selected: string[] }[];
};

export function emptyProductForm(
    category: string,
    groupNames: string[],
): ProductForm {
    return {
        images: [],
        name: '',
        category,
        brand: '',
        warranty: '',
        price: '',
        cash_price: '',
        compare_at: '',
        cost: '',
        delivery_fee: '',
        description: '',
        stock: {},
        groups: groupNames.map((name) => ({ name, values: [], selected: [] })),
    };
}

/**
 * What StoreMerchantProduct reads: blanks dropped, the brand and warranty as specs (labelled with the form's own
 * words), the chosen options, and each branch's quantity. In a cash-only category the price is the cash price.
 */
export function toPayload(
    data: ProductForm,
    publish: boolean,
    cashOnly: boolean,
    labels: { brand: string; warranty: string },
) {
    const blank = (value: string) =>
        value.trim() === '' ? null : value.trim();
    const specs = [
        { label: labels.brand, value: data.brand.trim() },
        { label: labels.warranty, value: data.warranty.trim() },
    ].filter((spec) => spec.value !== '');

    return {
        images: data.images,
        name: data.name,
        category: data.category,
        description: blank(data.description),
        specs,
        price: cashOnly ? null : blank(data.price),
        cash_price: cashOnly ? blank(data.price) : blank(data.cash_price),
        compare_at: blank(data.compare_at),
        cost: blank(data.cost),
        delivery_fee: blank(data.delivery_fee),
        options: data.groups
            .filter((group) => group.selected.length > 0)
            .map((group) => ({ name: group.name, values: group.selected })),
        stock: Object.entries(data.stock).map(([branch, quantity]) => ({
            branch,
            quantity: Number(quantity) || 0,
        })),
        publish: publish ? 1 : 0,
    };
}
