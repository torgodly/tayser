/** The applicant's own application, as ShowApplicantApplication sends it (explicit fields, IBAN masked). */
export type Application = {
    public_id: string;
    reference: string;
    status:
        | 'draft'
        | 'submitted'
        | 'missing_info'
        | 'rejected'
        | 'approved'
        | 'activated';
    editable: boolean;
    resume_step: number;
    completed_steps: number;
    ready_to_submit: boolean;
    owner_phone: string;
    owner_phone_masked: string;
    commercial_register: {
        cr_number: string;
        expires_on: string;
        tax_number: string | null;
        owner_name: string;
        legal_name: string;
    } | null;
    business: {
        trade_name: string;
        trade_name_en: string;
        category: string;
        city: string;
        store_phone: string;
        description: string | null;
    } | null;
    passport: {
        full_name: string;
        passport_number: string;
        nationality: string;
        birth_date: string;
        expires_on: string;
    } | null;
    /** Step 3 «الاسم الكامل» from step 1's owner name, until a passport is saved. */
    passport_prefill: { full_name: string } | null;
    branches: Branch[];
    documents: ApplicationDocument[];
    transfer_account: {
        bank: { public_id: string; name: string } | null;
        iban_masked: string;
        holder_name: string | null;
    } | null;
    sales_settings: {
        acceptance_mode: 'manual' | 'auto';
        response_hours: number;
        plan_months: number[];
        offers_pickup: boolean;
        offers_delivery: boolean;
    } | null;
    missing_items: {
        document: string;
        label: string;
        note: string | null;
        provided: boolean;
    }[];
    rejection: { reason: string; note: string | null } | null;
    rate_bps: number | null;
    saved_at: string;
    submitted_at: string | null;
    review_due_at: string | null;
    expires_at: string | null;
};

export type Branch = { name: string; address: string; city: string };

export type ApplicationDocument = {
    type: string;
    label: string;
    required: boolean;
    uploaded: boolean;
    format: 'pdf' | 'image' | null;
    /** The step whose photo this is (1 register, 3 passport), or null when uploaded in step 5. */
    from_step: number | null;
};

/** The refusal a step came back with, and what its result screen names. */
export type StepRefusal = {
    reason: string;
    cr_number?: string;
    expires_on?: string;
    holder_name?: string;
    legal_name?: string | null;
    /** A refused transfer account keeps what was typed («تعديل الحساب»). */
    bank?: string;
    iban?: string;
};

export type StepPageProps = {
    application: Application;
    banks: { public_id: string; name: string }[];
    reading: Record<string, string> | null;
    refusal: StepRefusal | null;
};
