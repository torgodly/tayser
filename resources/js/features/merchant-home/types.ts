/** Props of the merchant home (ShowMerchantDashboard); the deferred parts are undefined until they arrive. */
export type HomeKpis = {
    new: number;
    ready: number;
    ready_today: number;
    installments: { count: number; amount: number } | null;
};

export type HomeTask = {
    key: 'awaiting_reply' | 'installments_retrying' | 'running_low';
    count: number;
    references: string[];
    respond_by: string | null;
};

export type HomeOrderRow = {
    public_id: string;
    reference: string | null;
    product: string | null;
    customer: string;
    amount: number | null;
    status: string;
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
