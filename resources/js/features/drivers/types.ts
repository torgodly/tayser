export type PageMeta = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
};

/** A driver of the registry with what they carry now (DriverLoad::row). */
export type DriverRow = {
    public_id: string;
    name: string;
    /** «فرج ك.» */
    short_name: string;
    /** «092 ••• 6610» */
    phone_masked: string;
    /** «092 345 6610», for the edit form. */
    phone_display: string;
    vehicle: string | null;
    status: 'active' | 'suspended';
    branch: { public_id: string; name: string };
    created_at: string;
    suspended_at: string | null;
    suspended_by: string | null;
    load_count: number;
    out_count: number;
    delivered_today_count: number;
    cash_in_custody_amount: number;
    unsettled_difference_amount: number;
};

/** An open cash record of the driver: cash still with them, or a difference not settled. */
export type DriverCash = {
    public_id: string;
    status: 'awaiting_cash' | 'received' | 'discrepancy';
    expected_amount: number;
    received_amount: number | null;
    difference_amount: number | null;
    order: { public_id: string; reference: string };
    settlement: unknown;
};

/** The `?driver=` panel (ShowDriver): their orders today and their open cash. */
export type DriverDetails = DriverRow & {
    today: {
        public_id: string;
        status: string;
        order: {
            public_id: string;
            reference: string;
            customer: string;
            item: string | null;
        };
    }[];
    cash: DriverCash[];
};

export type DriversPageProps = {
    filters: {
        status: 'active' | 'suspended' | null;
        search: string | null;
        branch: string | null;
    };
    branch: { public_id: string; name: string } | null;
    branches: { public_id: string; name: string }[];
    counts: {
        active: number;
        with_orders: number;
        suspended: number;
        cash_in_custody_amount: number;
    };
    drivers: { data: DriverRow[]; meta: PageMeta };
    driver: DriverDetails | null;
};

/** What the server flashed after a registry step (`delivery_result`). */
export type DriverResult = {
    kind:
        | 'driver_added'
        | 'driver_updated'
        | 'driver_suspended'
        | 'driver_reactivated'
        | 'settled';
    driver?: { public_id: string; short_name: string };
    method?: 'handed_over' | 'deducted_by_agreement';
    amount?: number;
};
