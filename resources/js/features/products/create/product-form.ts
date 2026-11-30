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

/** A new product starts with no category: the merchant picks it (no silent default). */
export function emptyProductForm(groupNames: string[]): ProductForm {
    return {
        images: [],
        name: '',
        category: '',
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
 * What StoreMerchantProduct reads: blanks dropped, the brand and the warranty (whole months) as their own fields, the
 * chosen options, and each branch's quantity. In a cash-only category the price is the cash price.
 */
export function toPayload(
    data: ProductForm,
    publish: boolean,
    cashOnly: boolean,
) {
    const blank = (value: string) =>
        value.trim() === '' ? null : value.trim();

    return {
        images: data.images,
        name: data.name,
        category: data.category,
        description: blank(data.description),
        brand: blank(data.brand),
        warranty_months: blank(data.warranty),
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
