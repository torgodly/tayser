import type { PageMeta } from '@/components/server-pagination';

/** The in-store sale as the page receives it (SalePresenter): allow-listed fields only. */
export type SaleStatus =
    | 'cart'
    | 'awaiting_customer'
    | 'confirmed'
    | 'expired'
    | 'rejected_by_customer'
    | 'cancelled';

export type SaleOutcome =
    | 'within_limit'
    | 'not_registered'
    | 'pending_activation'
    | 'customer_rejected'
    | 'customer_blocked'
    | 'over_limit'
    | 'rejected_by_customer'
    | 'expired'
    | 'cancelled';

export type SaleRow = {
    public_id: string;
    reference: string;
    status: SaleStatus;
    outcome: SaleOutcome | null;
    customer: {
        name: string | null;
        first_name: string | null;
        /** For Arabic agreement in the copy naming them («أكّدت رحاب الطلب»); null: the generic masculine. */
        gender: 'male' | 'female' | null;
        phone: string;
    } | null;
    items: { count: number; names: string[] };
    amount: number;
    confirm_by: string | null;
    created_at: string;
    order: { public_id: string; reference: string | null } | null;
};

export type SaleLine = {
    variant: string;
    name: string | null;
    options: string | null;
    sku: string | null;
    category: string | null;
    image: string | null;
    quantity: number;
    unit_amount: number;
};

export type SaleDetails = SaleRow & {
    lines: SaleLine[];
    link_code: { code: string; expires_at: string; qr: string } | null;
    check: {
        plan_months: number | null;
        monthly_amount: number | null;
        difference_amount: number | null;
        can_request_limit_increase: boolean;
    } | null;
    /** A customer waiting for the bank: the day of its review («اليوم 2 من 3»). */
    activation: { day: number; of: number } | null;
};

/** A product the seller can add (SearchSellableVariants). */
export type CatalogItem = {
    public_id: string;
    name: string;
    options: string | null;
    sku: string | null;
    category: string | null;
    image: string | null;
    unit_amount: number;
    available: number;
};

export type SalesPageProps = {
    branch: { public_id: string; name: string };
    branches: { public_id: string; name: string }[];
    counts: {
        today: number;
        confirmed: number;
        awaiting_customer: number;
        expired: number;
        open: number;
    };
    sessions: { data: SaleRow[]; meta: PageMeta };
    filters: Record<string, string>;
    current: SaleDetails | null;
    catalog?: CatalogItem[];
};
