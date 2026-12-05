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
    | 'store_hidden'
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
    hidden_by_store: boolean;
    visibility: ProductVisibility;
    installments: boolean;
    price_change: PriceChange | null;
    stock: {
        available: number;
        reserved: number;
        tracked: boolean;
        /** The scarcest line under 3 (the running-low basis): its branch and options. */
        low: {
            available: number;
            branch: string;
            variant: string | null;
        } | null;
    };
};

/** The last merchant price change (MW-2.0 «معدّل اليوم», «كان …»). */
export type PriceChange = { at: string; previous_price: number | null };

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
    hidden_by_store: boolean;
    brand: string | null;
    warranty_months: number | null;
    price_change: PriceChange | null;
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
    publishable_drafts: number;
    price_changed_today: number;
    refreshed_at: string;
};

export type ProductSort = 'price' | '-price';

export type ProductsPageProps = {
    store: { status: 'pending_activation' | 'active' | 'suspended' };
    /**
     * `prices` false (a seller while the operations setting `sellers_see_product_prices` is off): product
     * rows, bundles and bundle products arrive without `price`, `price_change` and `quote`.
     */
    can: { manage: boolean; stock: boolean; prices: boolean };
    filters: {
        tab: ProductTab;
        search: string | null;
        category: string | null;
        branch: string | null;
        sort: ProductSort | null;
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
    /** The week's latest import that left rows to fix (staff who import). */
    last_import: {
        public_id: string;
        file_name: string | null;
        error_rows: number;
    } | null;
    bundles?: BundlesPanel;
};

export type ProductImport = {
    public_id: string;
    status: 'processing' | 'completed' | 'partial' | 'failed';
    file_name: string | null;
    branch: string;
    total_rows: number;
    processed_rows: number;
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
    row_errors: ImportRowError[];
    has_errors_file: boolean;
    created_at: string;
};

export type ImportSeverity = 'error' | 'rejected' | 'warning';

export type ImportRowError = {
    row: number;
    name: string | null;
    sku: string | null;
    messages: string[];
    issues: { problem: string; fix: string; severity: ImportSeverity }[];
};

/** Why a product would stop a bundle (ADR 0006 Catalog §11). */
export type BundleUnavailability = 'draft' | 'archived' | 'hidden' | 'sold_out';

export type BundleProduct = {
    public_id: string;
    name: string;
    price: number | null;
    image: string | null;
    unavailable?: BundleUnavailability | null;
};

export type BundleRow = {
    public_id: string;
    name: string;
    status: 'active' | 'stopped' | 'auto_stopped';
    products: BundleProduct[];
    image: string | null;
    images: ProductImage[];
    open_orders: number;
    price: number;
    plan_months: number[];
    quote: CustomerQuote;
    stopped_at: string | null;
    sold_out: string | null;
    stop_reason: BundleUnavailability | null;
};

export type BundlesPanel = {
    list: BundleRow[];
    active: number;
    max: number;
    candidates: BundleProduct[];
};
