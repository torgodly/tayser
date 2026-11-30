/** Props of the merchant home (ShowMerchantDashboard); the deferred parts are undefined until they arrive. */
export type HomeKpis = {
    new: number;
    /** Orders that were waiting for a reply this time yesterday («من أمس»). */
    new_yesterday: number;
    ready: number;
    ready_today: number;
    installments: { count: number; amount: number } | null;
    /** Each card's sparkline: per day over 30 days (sales, received, ready), per month over 12 (installments). */
    trend: {
        new: number[];
        ready: number[];
        sales: number[] | null;
        installments: number[] | null;
    };
};

/** «خطوات التفعيل» of a store pending activation (StoreActivationSteps). */
export type ActivationStep = {
    key: 'commercial_register' | 'documents' | 'transfer_account' | 'agreement';
    done: boolean;
    by: 'tayser' | 'you';
    details: Record<string, string | number | null>;
};

export type HomeTask = {
    key: 'awaiting_reply' | 'installments_not_deducted' | 'running_low';
    count: number;
    references: string[];
    respond_by: string | null;
    /** «منتج قارب على النفاد»: the first product running low, what is left and what accepted orders hold. */
    stock?: { product: string; available: number; reserved: number } | null;
};

export type HomeOrderRow = {
    public_id: string;
    reference: string | null;
    product: string | null;
    customer: string;
    amount: number | null;
    status: string;
    respond_by: string | null;
};

export type HomeSales = {
    months: { month: string; amount: number }[];
    top_products: { name: string; quantity: number }[];
    other_quantity: number;
    daily_orders: number[];
};

export type HomeBranch = { public_id: string; name: string };

export type MerchantHomeProps = {
    greeting: {
        name: string;
        organization: string;
        branch: string | null;
        today: string;
    };
    store: {
        status: 'pending_activation' | 'active' | 'suspended';
        suspension_reason: string | null;
    };
    activation: ActivationStep[] | null;
    /** The user finished or skipped the home tour (on any device). */
    tour_seen: boolean;
    is_first_day: boolean;
    branches: HomeBranch[];
    selected_branch: string | null;
    can: {
        financials: boolean;
        installments: boolean;
        sell: boolean;
        orders: boolean;
    };
    kpis?: HomeKpis;
    tasks?: HomeTask[];
    today_orders?: { total: number; rows: HomeOrderRow[] } | null;
    sales?: HomeSales | null;
};
