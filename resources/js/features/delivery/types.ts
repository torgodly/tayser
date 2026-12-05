/** The delivery board's KPI cards, which double as its tabs (App\Enums\Fulfilment\DeliveryBoardTab). */
export type DeliveryTab =
    | 'in_branch'
    | 'awaiting_driver'
    | 'assigned'
    | 'with_driver'
    | 'failed'
    | 'awaiting_cash';

export type FailureReason =
    | 'customer_unreachable'
    | 'wrong_address'
    | 'customer_postponed'
    | 'customer_refused'
    | 'other';

export type DriverRef = {
    public_id: string;
    name: string;
    /** «فرج ك.» */
    short_name: string;
    /** «092 ••• 6610» */
    phone_masked: string;
};

/** One delivery attempt (FulfilmentPresenter::delivery). */
export type Attempt = {
    public_id: string;
    attempt_no: number;
    status:
        | 'awaiting_driver'
        | 'assigned'
        | 'with_driver'
        | 'delivered'
        | 'failed'
        | 'rescheduled'
        | 'returned';
    status_label: string;
    driver: DriverRef | null;
    sms_status: 'pending' | 'sent' | 'failed' | null;
    /** Whether the driver got the order's text; false while pending or after it failed («سأتصل به»). */
    driver_sms_sent: boolean;
    scheduled_for: string | null;
    assigned_at: string | null;
    dispatched_at: string | null;
    delivered_at: string | null;
    failed_at: string | null;
    failure_reason: string | null;
    failure_note: string | null;
    customer_choice_by: string | null;
    pickup_by: string | null;
};

type OrderBase = {
    public_id: string;
    reference: string;
    status: string;
    payment_type: 'installment' | 'cash';
    plan_months: number | null;
    monthly_amount: number | null;
    total_amount: number;
    branch: { public_id: string; name: string };
    customer: { public_id: string; name: string; phone: string };
    fulfilment: 'pickup' | 'delivery';
    delivery_address: string | null;
    tab: DeliveryTab | null;
};

/** A row of the board (ShowDeliveryBoard::row). */
export type DeliveryRow = OrderBase & {
    items: string[];
    ready_at: string | null;
    delivery: Attempt | null;
    cash: {
        public_id: string;
        status: 'awaiting_cash' | 'received' | 'discrepancy';
        expected_amount: number;
        collected_at: string;
    } | null;
};

export type DeliveryItem = {
    public_id: string;
    name: string;
    options: string | null;
    quantity: number;
    line_amount: number;
    merchant_unit_amount: number | null;
    category: string | null;
    image: string | null;
    is_bundle: boolean;
    status: string;
};

export type TimelineEntry = {
    type: string;
    label: string;
    actor: { kind: 'staff' | 'customer' | 'system'; name: string | null };
    payload: Record<string, unknown> | null;
    at: string;
};

export type CashRecord = {
    public_id: string;
    status: 'awaiting_cash' | 'received' | 'discrepancy';
    driver: DriverRef | null;
    expected_amount: number;
    received_amount: number | null;
    /** Received less than expected, owed by the driver (dirham, ≥ 0); null until counted. */
    cash_shortfall: number | null;
    /** Handed over in excess (dirham, ≥ 0), never netted against a shortfall; null until counted. */
    cash_surplus: number | null;
    collected_at: string;
    received_at: string | null;
};

/** An active driver of the order's branch, with what they carry now (DriverLoad::row). */
export type DriverOption = DriverRef & {
    vehicle: string | null;
    load_count: number;
    delivered_today_count: number;
};

/** The `?order=` panel (ShowDeliveryDetails + the Product Card lines + the drivers it can go to). */
export type DeliveryDetails = OrderBase & {
    items: DeliveryItem[];
    timeline: TimelineEntry[];
    deliveries: Attempt[];
    pickup_code: {
        issued_at: string;
        used_at: string | null;
        attempts_left: number;
        locked_until: string | null;
    } | null;
    cash: CashRecord | null;
    drivers: DriverOption[];
};

export type PageMeta = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
};

export type DeliveryCounts = Record<DeliveryTab, number> & {
    failed_today: number;
    cash_with_drivers_amount: number;
};

export type DeliveryPageProps = {
    can: { drivers: boolean };
    filters: {
        tab: DeliveryTab | null;
        search: string | null;
        branch: string | null;
        fulfilment: 'pickup' | 'delivery' | null;
        from: string | null;
        to: string | null;
    };
    branch: { name: string } | null;
    active_drivers: number;
    branches: { public_id: string; name: string }[];
    orders: { data: DeliveryRow[]; meta: PageMeta };
    counts?: DeliveryCounts;
    delivery: DeliveryDetails | null;
};

/** What the server flashed after a step (`delivery_result`, App\Support\Fulfilment\DeliveryOutcome). */
export type DeliveryResult = {
    kind:
        | 'assigned'
        | 'dispatched'
        | 'delivered'
        | 'failed'
        | 'returned_after_two'
        | 'rescheduled'
        | 'returned'
        | 'cash_received'
        | 'cash_discrepancy';
    order?: { public_id: string; reference: string };
    delivery?: string;
    driver?: DriverRef | null;
    sms_status?: 'pending' | 'sent' | 'failed' | null;
    /** On `assigned` and `dispatched`: whether the driver got the order's text. */
    driver_sms_sent?: boolean;
    customer?: string;
    cash?: string | null;
    cash_amount?: number | null;
    attempt_no?: number;
    reason?: string;
    branch?: string;
    pickup_by?: string | null;
    scheduled_for?: string | null;
    expected_amount?: number;
    received_amount?: number | null;
    /** On `cash_received` / `cash_discrepancy`: dirham, ≥ 0; at most one of them is above 0. */
    cash_shortfall?: number;
    cash_surplus?: number;
    /** On `rescheduled`: why the previous attempt failed (DeliveryFailureReason) and its note. */
    reason_note?: string | null;
};
