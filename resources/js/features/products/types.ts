import type { PageMeta } from '@/components/server-pagination';

/** The MW-2 product screens' props (ShowMerchantProducts and its presenters): allow-listed fields only. */
export type ProductTab =
    | 'all'
    | 'drafts'
    | 'published'
    | 'archived'
    | 'cash_only'
    | 'running_low';

export type ProductVisibility =
    | 'published'
    | 'draft'
    | 'archived'
    | 'hidden'
    | 'after_activation'
    | 'auto_hidden';

export type ProductRow = {
    public_id: string;
    name: string;
    sku: string | null;
    options: string | null;
    variants_count: number;
    image: string | null;
    category: { public_id: string; name: string };
    price: number | null;
    status: 'draft' | 'published' | 'archived';
    visibility: ProductVisibility;
    installments: boolean;
    stock: { available: number; reserved: number; tracked: boolean };
};

export type NamedRef = { public_id: string; name: string };

export type CategoryOption = NamedRef & {
    installments_allowed: boolean;
    cash_allowed: boolean;
};

export type PlanQuote = {
    months: number;
    monthly_amount: number;
    last_amount: number;
    total_amount: number;
};

/** What the customer pays (CustomerPricing); never the rate. */
export type CustomerQuote = {
    installment_price: number | null;
    plan: PlanQuote | null;
    cash_price: number | null;
};

export type BranchStockLine = {
    branch: NamedRef;
    quantity: number;
    reserved: number;
    available: number;
    is_available: boolean;
    can_manage: boolean;
};

export type ProductVariant = {
    public_id: string;
    label: string;
    options: Record<string, string>;
    sku: string | null;
    price: number | null;
    cash_price: number | null;
    quote: CustomerQuote;
    stocks: BranchStockLine[];
};

export type ProductImage = {
    uuid: string;
    name: string;
    size: number;
    url: string;
};

export type ProductDetails = {
    public_id: string;
    name: string;
    sku: string | null;
    description: string | null;
    specs: { label: string; value: string }[];
    category: string;
    status: ProductRow['status'];
    hidden_by_tayser: boolean;
    prices: {
        installment: number | null;
        cash: number | null;
        compare_at: number | null;
        cost: number | null;
        delivery_fee: number | null;
    };
    allowed_plan_months: number[];
    images: ProductImage[];
    variants: ProductVariant[];
    open_orders: number;
    active_bundles: string[];
    last_edited: { by: string; at: string } | null;
};

export type PublicationReview = {
    public_id: string;
    name: string;
    status: ProductRow['status'];
    ready: boolean;
    conditions: Record<string, boolean>;
    installments: boolean;
    category: string;
    price: number | null;
    quote: CustomerQuote;
    months: number[];
    stock: number;
    images: number;
};

export type ProductCounts = Record<ProductTab, number> & {
    refreshed_at: string;
};

export type ProductsPageProps = {
    store: { status: 'pending_activation' | 'active' | 'suspended' };
    can: { manage: boolean; stock: boolean };
    filters: {
        tab: ProductTab;
        search: string | null;
        category: string | null;
        branch: string | null;
    };
    branches: NamedRef[];
    categories: CategoryOption[];
    offered_months: number[];
    products: { data: ProductRow[]; meta: PageMeta };
    counts?: ProductCounts;
    setup: { transfer_account: { bank: string; last4: string } | null } | null;
    product: ProductDetails | null;
    review: PublicationReview | null;
    import: ProductImport | null;
    bundles?: BundlesPanel;
};

export type ProductImport = {
    public_id: string;
    status: 'processing' | 'completed' | 'partial' | 'failed';
    file_name: string | null;
    branch: string;
    total_rows: number;
    valid_rows: number;
    error_rows: number;
    created_count: number;
    updated_count: number;
    failure_reason:
        | 'invalid_file'
        | 'columns_changed'
        | 'no_rows'
        | 'all_rows_invalid'
        | null;
    row_errors: { row: number; name: string | null; messages: string[] }[];
    has_errors_file: boolean;
    created_at: string;
};

export type BundleProduct = {
    public_id: string;
    name: string;
    price: number | null;
    image: string | null;
};

export type BundleRow = {
    public_id: string;
    name: string;
    status: 'active' | 'stopped' | 'auto_stopped';
    products: BundleProduct[];
    image: string | null;
    price: number;
    plan_months: number[];
    quote: CustomerQuote;
    stopped_at: string | null;
    sold_out: string | null;
};

export type BundlesPanel = {
    list: BundleRow[];
    active: number;
    max: number;
    candidates: BundleProduct[];
};
