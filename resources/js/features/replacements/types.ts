import type { PageMeta } from '@/components/server-pagination';

/** The MW-5 replacement screens' props (ShowMerchantReplacements and ReplacementPresenter): allow-listed fields only. */
export type ReplacementTab = 'new' | 'inspecting' | 'replaced' | 'rejected';

export type ReplacementStatus =
    | 'new'
    | 'out_of_window'
    | 'accepted_for_inspection'
    | 'inspecting'
    | 'replacement_ready'
    | 'no_replacement'
    | 'replaced'
    | 'rejected'
    | 'disputed'
    | 'escalated';

export type RejectionReason =
    | 'no_defect_found'
    | 'misuse_damage'
    | 'incomplete_or_altered'
    | 'window_exceeded'
    | 'other'
    | 'agent_warranty';

export type InspectionMethod = 'customer_brings' | 'store_driver_collects';

export type NamedRef = { public_id: string; name: string };

export type ReplacementRow = {
    public_id: string;
    reference: string;
    status: ReplacementStatus;
    branch: NamedRef;
    order: {
        reference: string;
        total_amount: number;
        fulfilment: 'pickup' | 'delivery';
    };
    product: {
        name: string;
        options: string | null;
        image: string | null;
        noun: string | null;
        grammatical_gender: 'masculine' | 'feminine' | null;
    };
    customer: {
        name: string;
        first_name: string;
        phone: string;
        gender: 'male' | 'female' | null;
    };
    defect_summary: string;
    within_window: boolean;
    goodwill: boolean;
    rejection_reason: RejectionReason | null;
    rejection_note: string | null;
    arbitration_decision: 'replace' | 'uphold_rejection' | null;
    respond_by: string;
    inspection_by: string | null;
    replace_by: string | null;
    replaced_at: string | null;
    closed_at: string | null;
    created_at: string;
};

export type BranchStock = NamedRef & { available: number; own: boolean };

export type ReplacementDetails = ReplacementRow & {
    defect_description: string;
    category: string;
    delivered_at: string;
    window_day: number;
    window_days: number;
    delivery_address: string | null;
    plan: { months: number; monthly_amount: number | null } | null;
    line_amount: number;
    inspection_method: InspectionMethod | null;
    accepted_at: string | null;
    received_at: string | null;
    decided_at: string | null;
    supplier_ordered_at: string | null;
    supplier_days: number;
    replacement_ready_at: string | null;
    replacement_branch: NamedRef | null;
    code_length: number;
    code_locked_until: string | null;
    escalated_at: string | null;
    disputed_at: string | null;
    dispute_note: string | null;
    dispute_by: string | null;
    arbitration_note: string | null;
    arbitrated_at: string | null;
    photos: { customer: string[]; inspection: string[] };
    stock: BranchStock[];
};

export type ReplacementFilters = {
    status: ReplacementTab | null;
    search: string | null;
    branch: string | null;
    from: string | null;
    to: string | null;
    fulfilment: 'pickup' | 'delivery' | null;
    recent: 'month' | null;
};

export type ReplacementCounts = {
    new: number;
    due_today: number;
    inspecting: number;
    replaced: number;
    rejected: number;
    refreshed_at: string;
};

export type ReplacementsPageProps = {
    filters: ReplacementFilters;
    branch: NamedRef | null;
    branches: NamedRef[];
    requests: { data: ReplacementRow[]; meta: PageMeta };
    counts?: ReplacementCounts;
    request: ReplacementDetails | null;
};

/** The server's outcome of the last decision (`replacement_result`, flashed once). */
export type ReplacementResult = {
    kind:
        | 'accepted'
        | 'rejected'
        | 'warranty'
        | 'ready'
        | 'supplier'
        | 'replaced'
        | 'evidence'
        | 'arrived';
    request: string;
};
