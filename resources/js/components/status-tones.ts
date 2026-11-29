/**
 * Every domain status enum (`*_status` under `enums` in lang/{ar,en}/*.php, served to the frontend as the `statuses`
 * namespace) mapped onto the Status Badge's canonical tones (2112:141). The design's usage map: Completed ← paid,
 * active, approved, matched; In Progress ← new, scheduled, in transit; In Review ← waiting on someone, grace, to approve;
 * Blocked ← rejected, late, stopped, expired, failed; Draft ← draft only. Other neutral end states (cancelled,
 * archived, hidden) use `neutral`, the Tag Soft Neutral look without an icon.
 */
export type StatusTone =
    | 'draft'
    | 'in_progress'
    | 'in_review'
    | 'completed'
    | 'blocked'
    | 'neutral';

export const statusTones = {
    account_change_status: {
        pending_otp: 'in_review',
        tayser_review: 'in_progress',
        bank_confirming: 'in_progress',
        active: 'completed',
        rejected: 'blocked',
    },
    activation_status: {
        submitted: 'in_progress',
        under_review: 'in_review',
        awaiting_document: 'in_review',
        awaiting_customer: 'in_review',
        activated: 'completed',
        rejected: 'blocked',
    },
    auto_debit_mandate_status: { active: 'completed', stopped: 'blocked' },
    banner_status: {
        draft: 'draft',
        published: 'completed',
        withdrawn: 'blocked',
    },
    branch_status: {
        setting_up: 'in_progress',
        active: 'completed',
        inactive: 'blocked',
    },
    bundle_status: {
        active: 'completed',
        stopped: 'blocked',
        auto_stopped: 'blocked',
    },
    cash_collection_status: {
        awaiting_cash: 'in_review',
        received: 'completed',
        discrepancy: 'blocked',
    },
    checkout_status: {
        awaiting_customer_code: 'in_review',
        awaiting_activation: 'in_review',
        placed: 'in_progress',
        cancelled: 'neutral',
    },
    customer_status: {
        registered: 'neutral',
        pending_activation: 'in_progress',
        active: 'completed',
        rejected: 'blocked',
        suspended: 'blocked',
        frozen: 'blocked',
    },
    deduction_batch_status: {
        draft: 'draft',
        exported: 'in_progress',
        results_imported: 'in_review',
        reconciled: 'completed',
        approved: 'completed',
        closed: 'neutral',
    },
    delivery_sms_status: {
        pending: 'in_progress',
        sent: 'completed',
        failed: 'blocked',
    },
    delivery_status: {
        awaiting_driver: 'in_review',
        assigned: 'in_progress',
        with_driver: 'in_progress',
        delivered: 'completed',
        failed: 'blocked',
        rescheduled: 'in_progress',
        returned: 'in_review',
    },
    document_request_status: {
        requested: 'in_review',
        uploaded: 'completed',
        expired: 'blocked',
    },
    driver_status: { active: 'completed', suspended: 'blocked' },
    installment_plan_status: {
        active: 'completed',
        completed: 'completed',
        cancelled: 'neutral',
    },
    installment_status: {
        scheduled: 'in_progress',
        due: 'in_review',
        pending_bank_confirmation: 'in_review',
        deducted: 'completed',
        retrying: 'in_review',
        failed: 'blocked',
        moved_to_end: 'in_review',
        transferred: 'completed',
    },
    invoice_status: {
        upcoming: 'in_progress',
        issued: 'in_review',
        overdue: 'blocked',
        paid: 'completed',
    },
    limit_increase_status: {
        awaiting_customer: 'in_review',
        customer_rejected: 'blocked',
        at_bank: 'in_progress',
        awaiting_bank_manager: 'in_review',
        approved: 'completed',
        partially_approved: 'completed',
        rejected: 'blocked',
        expired: 'blocked',
        withdrawn: 'neutral',
    },
    merchant_application_status: {
        draft: 'draft',
        submitted: 'in_review',
        missing_info: 'in_review',
        rejected: 'blocked',
        approved: 'completed',
        activated: 'completed',
    },
    merchant_status: {
        pending_activation: 'in_progress',
        active: 'completed',
        suspended: 'blocked',
    },
    merchant_transfer_status: {
        scheduled: 'in_progress',
        paused: 'blocked',
        late: 'blocked',
        failed: 'blocked',
        sent: 'in_progress',
        received: 'completed',
    },
    order_item_status: {
        pending: 'in_review',
        accepted: 'completed',
        rejected: 'blocked',
    },
    order_status: {
        new: 'in_progress',
        accepted: 'completed',
        preparing: 'in_progress',
        ready: 'completed',
        with_driver: 'in_progress',
        delivered: 'completed',
        completed: 'completed',
        rejected: 'blocked',
        partially_rejected: 'in_review',
        auto_rejected: 'blocked',
        cancelled_by_customer: 'neutral',
        on_hold: 'in_review',
        delivery_failed: 'blocked',
    },
    payment_status: {
        pending_verification: 'in_review',
        verified: 'completed',
        not_found: 'blocked',
    },
    product_import_status: {
        processing: 'in_progress',
        completed: 'completed',
        partial: 'in_review',
        failed: 'blocked',
    },
    product_question_status: {
        unanswered: 'in_review',
        published: 'completed',
        hidden: 'neutral',
    },
    product_report_status: {
        open: 'in_review',
        hidden: 'neutral',
        dismissed: 'neutral',
    },
    product_status: {
        draft: 'draft',
        published: 'completed',
        archived: 'neutral',
    },
    risk_flag_status: {
        active: 'blocked',
        lift_requested: 'in_review',
        lifted: 'completed',
    },
    salary_update_status: {
        pending: 'in_review',
        confirmed: 'completed',
        rejected: 'blocked',
    },
    sale_session_status: {
        cart: 'neutral',
        awaiting_customer: 'in_review',
        confirmed: 'completed',
        expired: 'blocked',
        rejected_by_customer: 'blocked',
        cancelled: 'neutral',
    },
} as const satisfies Record<string, Record<string, StatusTone>>;

export type StatusDomain = keyof typeof statusTones;

/** The statuses of one domain ("order_status" → "new" | "accepted" | …). */
export type StatusOf<D extends StatusDomain> = keyof (typeof statusTones)[D];

/** The canonical tone of a domain status; unknown values (a newer enum case) fall back to neutral. */
export function toneOf(domain: StatusDomain, status: string): StatusTone {
    const tones: Record<string, StatusTone> = statusTones[domain];

    return tones[status] ?? 'neutral';
}
