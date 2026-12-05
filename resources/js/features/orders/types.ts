import type { PageMeta } from '@/components/server-pagination';

/** The MW-3 orders screens' props (ShowMerchantOrders and MerchantOrderPresenter): allow-listed fields only. */
export type OrderTab =
    | 'needs_action'
    | 'new'
    | 'preparing'
    | 'ready'
    | 'delivered'
    | 'closed';

export type OrderStatus =
    | 'new'
    | 'accepted'
    | 'preparing'
    | 'ready'
    | 'with_driver'
    | 'delivered'
    | 'completed'
    | 'rejected'
    | 'partially_rejected'
    | 'auto_rejected'
    | 'cancelled_by_customer'
    | 'on_hold'
    | 'delivery_failed';

export type HoldReason =
    | 'capacity_changed'
    | 'out_of_stock'
    | 'customer_suspended'
    | 'bank_unreachable'
    | 'not_on_sale'
    | 'store_suspended'
    | 'installment_selling_suspended';

export type RejectionReason =
    | 'out_of_stock'
    | 'no_delivery_area'
    | 'defective'
    | 'other';

export type NamedRef = { public_id: string; name: string };

/** The i18next context for Arabic agreement with the customer («ألغت رحاب»); null: the generic masculine. */
export type CustomerGender = 'male' | 'female';

/** The common noun the copy names a product by, with its grammatical gender («نفدت الغسالة»). */
export type ProductNoun = {
    noun: string | null;
    grammatical_gender: 'masculine' | 'feminine' | null;
};

export type OrderRow = {
    public_id: string;
    reference: string;
    status: OrderStatus;
    source: 'app' | 'in_store' | 'bundle';
    payment_type: 'installment' | 'cash';
    plan_months: number | null;
    monthly_amount: number | null;
    total_amount: number;
    branch: NamedRef;
    customer: { public_id: string; name: string; phone: string };
    customer_first_name: string;
    customer_gender: CustomerGender | null;
    respond_by: string;
    seconds_to_respond: number;
    hold_reason: HoldReason | null;
    rejection_reason: string | null;
    created_at: string;
    items: string[];
    split: boolean;
    fulfilment: 'pickup' | 'delivery';
    held_from: string | null;
    deadline_paused: boolean;
    auto_accepted: boolean;
    accepted_at: string | null;
    ready_at: string | null;
    delivered_at: string | null;
    closed_at: string | null;
};

export type OrderItem = ProductNoun & {
    public_id: string;
    name: string;
    options: string | null;
    quantity: number;
    unit_amount: number;
    line_amount: number;
    monthly_amount: number | null;
    status: 'pending' | 'accepted' | 'rejected';
    rejection_reason: string | null;
    merchant_unit_amount: number | null;
    category: string | null;
    image: string | null;
    available: number | null;
    is_bundle: boolean;
    components: { name: string; options: string | null }[];
};

export type OrderHold = {
    reason: HoldReason;
    difference_amount: number | null;
    sold_out_item: string | null;
    sold_out: ProductNoun | null;
    transfer_branches: (NamedRef & { available: number })[];
    /** When the bank is asked again (every five minutes) for an order it did not answer. */
    next_retry_at: string | null;
};

export type OrderDetails = Omit<OrderRow, 'items'> & {
    items: OrderItem[];
    delivery_address: string | null;
    hold_explanation: string | null;
    rejection_note: string | null;
    customer_decision_by: string | null;
    merchant_net_amount?: number;
    tayser_share_amount?: number;
    hold: OrderHold | null;
};

export type OrderCounts = {
    needs_action: number;
    new: number;
    preparing: number;
    ready: number;
    delivered_this_month: number;
    due_soon: number;
    refreshed_at: string;
};

export type OrderFilters = {
    status: OrderTab | null;
    search: string | null;
    branch: string | null;
    from: string | null;
    to: string | null;
    payment: string | null;
    source: string | null;
    fulfilment: string | null;
    /** «مسلّمة» and «ملغاة» without a period: this month's deliveries, this week's closed orders. */
    recent: 'month' | 'week' | null;
};

export type OrdersPageProps = {
    can: {
        respond: boolean;
        financials: boolean;
        handover: boolean;
        acceptance_settings: boolean;
        /** «بدء التجهيز» right after a partial acceptance (operations setting `prepare_before_customer_confirms`). */
        prepare_partial: boolean;
    };
    filters: OrderFilters;
    branch: {
        name: string;
        acceptance_mode: 'manual' | 'auto';
        response_hours: number;
    } | null;
    branches: NamedRef[];
    orders: { data: OrderRow[]; meta: PageMeta };
    counts?: OrderCounts;
    order: OrderDetails | null;
};

/** What the server flashed after a decision (`order_result`). */
export type OrderResult =
    | {
          kind:
              | 'accepted'
              | 'preparing'
              | 'ready'
              | 'resumed'
              | 'partial'
              | 'rejected';
      }
    | {
          kind: 'bulk_accepted';
          accepted: string[];
          held: { reference: string; reason: HoldReason }[];
          refused: string[];
      }
    | {
          kind: 'transferred';
          reference: string;
          branch: string;
          respond_by: string;
      };
