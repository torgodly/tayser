export type InstallmentStatus =
    | 'scheduled'
    | 'due'
    | 'pending_bank_confirmation'
    | 'deducted'
    | 'retrying'
    | 'failed'
    | 'moved_to_end'
    | 'transferred';

/** The KPI cards, which double as the list's tabs (App\Data\Plans\InstallmentListFilter::TABS). */
export type InstallmentTab =
    | 'expected'
    | 'second_attempt'
    | 'collected'
    | 'moved_to_end';

export type Figure = { count: number; amount: number };

/** An installment as CollectionPresenter shows it to the store: abbreviated customer, no account, salary or limit. */
export type InstallmentLine = {
    public_id: string;
    reference: string;
    sequence: number;
    of: number;
    order_reference: string;
    plan: string;
    customer: string;
    due_month: string;
    amount: number;
    status: InstallmentStatus;
    status_label: string;
    method: 'api' | 'file' | 'branch' | null;
    moved_from: boolean;
};

/** The installment's days (MerchantInstallmentPresenter::timing). */
export type InstallmentTiming = {
    deducted_at: string | null;
    deduct_on: string;
    retry_on: string;
    moved_to: { sequence: number; due_month: string } | null;
};

/** A row of the month (MerchantInstallmentPresenter::row). */
export type InstallmentRow = InstallmentLine &
    InstallmentTiming & {
        phone: string;
        product: string | null;
        salary_moved: boolean;
        plan_last_month: string;
        attempts: unknown[];
    };

export type AwaitingBank = {
    bank: string;
    count: number;
    amount: number;
    expected_by: string | null;
};

export type InstallmentsPayload = {
    summary: {
        month: string;
        expected: Figure;
        collected: Figure;
        second_attempt: Figure;
        moved_to_end: Figure;
        awaiting_bank: Figure;
    };
    status: {
        stale: { last_updated_at: string | null } | null;
        awaiting: AwaitingBank[];
    };
    data: InstallmentRow[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
};

/** The customer's plan (ShowInstallmentPlan), focused on the installment the row opened. */
export type PlanDetails = {
    public_id: string;
    order_reference: string;
    product: string | null;
    customer: string;
    status: 'active' | 'completed' | 'cancelled';
    months: number;
    months_now: number;
    starts_on: string;
    ends_on: string;
    first_ends_on: string;
    total_amount: number;
    paid_amount: number;
    remaining_amount: number;
    moved_count: number;
    salary_moved: boolean;
    installments: (InstallmentLine & InstallmentTiming)[];
    focus: string;
};

export type Branch = { public_id: string; name: string };

export type InstallmentsPageProps = {
    can: { transfers: boolean };
    filters: {
        month: string;
        tab: InstallmentTab | null;
        search: string | null;
        branch: string | null;
        fulfilment: 'pickup' | 'delivery' | null;
    };
    month: { value: string; transfer_on: string | null };
    months: string[];
    branch: Branch | null;
    branches: Branch[];
    installments?: InstallmentsPayload;
    plan: PlanDetails | null;
};

export type TransferStatus =
    | 'scheduled'
    | 'paused'
    | 'late'
    | 'failed'
    | 'sent'
    | 'received';

/** A monthly transfer (CollectionPresenter::transfer, the store's view). */
export type TransferRow = {
    public_id: string;
    reference: string;
    month: string;
    scheduled_on: string;
    bank: string;
    amount: number;
    installment_count: number;
    status: TransferStatus;
    status_label: string;
    paused_reason: string | null;
    paused_reason_label: string | null;
    bank_reference: string | null;
    received_at: string | null;
};

export type NextTransfer = {
    amount: number;
    installment_count: number;
    expected_on: string | null;
    /** Null while the month's transfer is not prepared yet (a forecast of what was deducted). */
    status: TransferStatus | null;
    paused_reason: string | null;
};

export type TransfersPayload = {
    account: { bank: string; last4: string } | null;
    summary: {
        monthly_average: number;
        last_transfer: { amount: number; received_at: string | null } | null;
        this_year: number;
        next_transfer: NextTransfer;
    };
    late: { scheduled_on: string; days: number; bank: string } | null;
    transfers: { data: TransferRow[]; meta: InstallmentsPayload['meta'] };
};

/** «تفاصيل تحويل» (ShowMerchantBankTransfers::transfer). */
export type TransferDetails = TransferRow & {
    second_attempt_count: number;
    installments: InstallmentLine[];
    installments_total: number;
};

export type BankTransfersPageProps = {
    page?: TransfersPayload;
    transfer: TransferDetails | null;
};
