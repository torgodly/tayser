# Tayser V2: domain model (build contract)

This is the contract every backend slice implements. Business rules: `docs/spec/rules.md`. Screens and fields: `docs/spec/merchant-web.md`, `bank-web.md`, `admin-web.md`. ADRs: `docs/decisions/`.
Conventions:
- bigint `id` plus ULID `public_id` on every table;
- amounts are integer dirham (`*_amount`) and rates are basis points (`*_bps`);
- statuses are state classes (S) or backed enums (E);
- foreign keys have an explicit delete rule, defaulting to `restrictOnDelete`.

## 1. Organizations and identity (Identity, Organizations)

| Model | Key fields | Notes |
| --- | --- | --- |
| TayserOrganization | name | A single row |
| Bank | name, code, integration_mode E(manual, api), deduction_day (25), retry_day (28), transfer_day (1), limit_policy E(none, fixed_ratio, bank_decides), base_ratio_bps (3300), officer_limit_ratio_bps (5000), status E(active, suspended) | A partner bank |
| Merchant | legal_name, trade_name, cr_number, category, logo, rate_bps (p), cash_enabled flag, offered_plan_months (set of 3/6/12), min_installment_amount, max_installment_amount, fulfilment flags (pickup, delivery), auto_accept flag, auto_debit flag, status S(pending_activation, active, suspended) + suspension_reason, installment_selling_suspended_at | Created when its application is approved |
| MerchantApplication | owner phone/name, CR data, passport data, business data, branches draft, transfer account draft, sales settings draft, consents, step, status S(draft, submitted, missing_info, rejected, approved, activated), missing_items, rejection_reason, reviewed_by | Onboarding flow MW0.4, A-3.1 |
| Branch | merchant, name, address, hours, after_hours_reply, acceptance_mode E(manual, auto), response_hours (24), status E(setting_up, active, inactive) | |
| User | name, phone (E.164, unique), email nullable, password, organization morph, branch nullable, locale, status E(invited, active, suspended), last_login_at | Staff of any organization |
| Invitation | organization morph, branch, role, phone, token hash, expires_at (+7 d), accepted_at | |
| TrustedDevice | user, fingerprint hash, name, first_seen_at, last_seen_at | New devices require a code |
| OtpChallenge | phone, purpose E, code hash, expires_at, attempts, resend_available_at, consumed_at | Generic codes |

## 2. Customers and activation (Customers, Activation, Risk)

| Model | Key fields | Notes |
| --- | --- | --- |
| Customer | name, phone, national_id (encrypted, plus a hash for lookup), bank, employer, sector, declared_salary_amount, bank_salary_amount, available_amount (from the bank), status S(registered, pending_activation, active, rejected, suspended, frozen), flags: salary_transferred_at, failure_flagged_at, purchase_blocked reason | Self-registers in the mobile app later; seeded for now |
| ActivationRequest | customer, bank, submitted data snapshot, field_matches (json: field → match/mismatch), assigned_to, status S(submitted, under_review, awaiting_document, awaiting_customer, activated, rejected), rejection_reason, decided_by/at, reopened_by | B-2.x |
| DocumentRequest | activation_request, document type, note, due_at (+5 d), uploaded file, status E(requested, uploaded, expired) | |
| SalaryUpdate | customer, old/new salary, source E(customer, bank), status E(pending, confirmed, rejected) | GS11-01 |
| SalaryTransferAlert | customer, from_bank, detected_at, status E(open, contacted, resolved, legal), notes | GS11-02, B-7 |
| RiskFlag | customer, type E(three_failures, salary_transfer, fraud_suspected), raised_at, status E(active, lift_requested, lifted), lifted via an ApprovalRequest | |
| SensitiveReveal | user, subject morph, field, reason, expires_at (+5 min) | Audited |

## 3. Catalog (Catalog)

| Model | Key fields | Notes |
| --- | --- | --- |
| Category | name (ar/en), installments_allowed, cash_only | Admin A-6.2 |
| Product | merchant, category, name, sku, description, specs, merchant_cash_amount, merchant_installment_amount, compare_at_amount, cost_amount, allowed_plan_months, status S(draft, published, archived), hidden_by_tayser_at + reason | Images in medialibrary |
| ProductVariant | product, options json, price overrides | |
| BranchStock | variant, branch, quantity, reserved | available = quantity − reserved |
| Bundle | merchant, name, items (2–5), bundle prices, plan months, status E(active, stopped, auto_stopped) | At most 3 active per merchant |
| ProductImport | merchant, file, totals, errors file, status E(processing, completed, partial, failed) | Excel |
| ProductQuestion | product, customer, question, answer, status E(unanswered, published, hidden) | |
| Banner | title, image, target, schedule, status | Admin A-6.1 |

## 4. Selling, orders and fulfilment (Sales, Orders, Fulfilment)

| Model | Key fields | Notes |
| --- | --- | --- |
| Checkout | customer, payment_type E(installment, cash), status E(awaiting_customer_code, placed, cancelled), confirmation code challenge | A cart across merchants. It produces one Order per merchant |
| SaleSession | branch, seller, customer phone, items, link_code (valid 10 min), confirm_deadline (30 min), status S(cart, awaiting_customer, confirmed, expired, rejected_by_customer, cancelled) | In-store sale, MW-1.2 |
| Order | checkout, merchant, branch, customer, reference `TS-#####`, source E(app, in_store, bundle), payment_type, fulfilment E(pickup, delivery), address, snapshot (rate_bps, prices, plan months, schedule), totals, respond_by, status S(new, accepted, preparing, ready, with_driver, delivered, completed, rejected, partially_rejected, auto_rejected, cancelled_by_customer, on_hold, delivery_failed) | |
| OrderItem | order, variant/bundle, quantity, snapshot prices, status E(pending, accepted, rejected) + reason | |
| OrderEvent | order, type, actor morph, payload | The timeline |
| PickupCode | order, code hash (4 digits), attempts, locked_until | 3 attempts, then a lock |
| Driver | merchant, branch, name, phone, vehicle, status E(active, suspended) | No login |
| Delivery | order, driver, attempt_no, sms_status, status S(awaiting_driver, assigned, with_driver, delivered, failed, rescheduled, returned), failure_reason | At most 2 attempts |
| CashCollection | order, driver, expected_amount, received_amount, difference_amount, received_by, status E(awaiting_cash, received, discrepancy) | |
| ReplacementRequest | reference `EX-####`, order, item, defect, photos, respond_by (2 business days), status S(new, accepted_for_inspection, inspecting, replacement_ready, replaced, rejected, disputed, escalated, out_of_window, no_replacement), arbitration decision | Must be requested within 7 days of delivery |

## 5. Credit and collection (LimitIncrease, Plans, Deductions, Transfers)

| Model | Key fields | Notes |
| --- | --- | --- |
| LimitIncreaseRequest | reference `LR-YYYY-####`, merchant, customer, linked order/session, requested_increase_amount, reason, customer_deadline (+48 h), bank_deadline (+48 h), approved_amount, decided_by, status S(awaiting_customer, customer_rejected, at_bank, awaiting_bank_manager, approved, partially_approved, rejected, expired, withdrawn), next_allowed_at (+30 d after a rejection) | Officer decides up to 50% of salary; above that, the manager |
| InstallmentPlan | order, customer, merchant, bank, months, monthly_amount, starts_on (first deduction day after delivery), ends_on, status S(active, completed, cancelled) | Created at delivery |
| Installment | plan, sequence, due_month (date), amount, status S(scheduled, due, pending_bank_confirmation, deducted, retrying, failed, moved_to_end, transferred), attempts | |
| DeductionBatch | bank, month, file (export), result file (import), totals, status S(draft, exported, results_imported, reconciled, approved, closed) | B-5 |
| DeductionAttempt | installment, batch, attempt_no (1 = day 25, 2 = day 28), result E(success, failed, partial_as_failed), reason | |
| MonthClose | bank, month, closed_by, closed_at | Blocked while a batch is unapproved |
| MerchantTransfer | bank, merchant, month, amount, installment_count, reference, status S(scheduled, sent, received, late, paused, failed), paused_reason | A monthly batch per merchant |
| TransferAccount | merchant, bank, iban (encrypted, masked), holder, is_active, tayser_verified_at, bank_confirmed_at | |
| AccountChangeRequest | merchant, new account, otp, status S(pending_otp, tayser_review, bank_confirming, active, rejected), rejection_reason | Transfers pause until it is resolved |

## 6. Tayser revenue and accounting (TayserShare, Ledger)

| Model | Key fields | Notes |
| --- | --- | --- |
| ShareAccrual | merchant, source morph (installment or cash order), base_amount, rate_bps, share_amount, accrued_on | |
| TayserInvoice | reference `INV-TS-YYYY-MM-####`, merchant, period, lines, total_amount, paid_amount, issued_on (1st of the next month), due_on, status S(upcoming, issued, overdue, paid), reminders | |
| MerchantPayment | merchant, invoice nullable (a payment without an invoice is matched by finance), amount, method E(transfer, cheque, cash, auto_debit), reference, receipt, recorded_by, status E(pending_verification, verified, not_found) | |
| LedgerAccount | book morph (merchant, bank or Tayser), code, name, type E(asset, liability, revenue, expense, equity) | |
| JournalEntry | book, event type, source morph, posted_at, reversal_of, memo | Immutable |
| JournalLine | entry, account, debit_amount, credit_amount | Balanced per entry |
| AdjustmentRequest | uses ApprovalRequest | Second approval |

## 7. Governance, messaging, notifications and reports

| Model | Key fields | Notes |
| --- | --- | --- |
| ApprovalRequest | See ADR 0003 | Maker-checker |
| Setting (spatie/laravel-settings) | cash_purchase_mode E(off, all, selected_merchants), dunning_reminder_days (7), dunning_suspend_days (30), share defaults | Changes go through approval. The emergency cash stop is immediate |
| Conversation | type E(customer_merchant, product_question, support, bank_tayser), subject morph, participants, status E(open, closed) | |
| Message | conversation, sender morph, body, attachments, status | |
| Ticket | reference `TK-YYYY-####`, opened_by morph, category, subject, assignee, status E(open, awaiting_team, awaiting_requester, closed), rating | |
| FraudCase | customer, opened_by, frozen_at, status E(frozen, cleared, confirmed), decision via approval | |
| Recommendation | audience morph, type, title, why, impact_amount, status E(new, applied, dismissed) | |
| Activity (audit) | spatie activitylog | |

## 8. Cross-cutting invariants (each is a test)

1. **Available check at checkout:**
   - the sum of new monthly installments plus existing plans must be ≤ the customer's available amount;
   - otherwise the order is rejected with `over_limit` and a suggestion.
2. **Customer-facing data:**
   - Customer-facing resources never expose rate_bps, the merchant base prices or the share.
   - Merchant-facing resources never expose national ID or salary.
3. **Order acceptance reserves stock** and holds the customer's available amount. Rejection or expiry releases both.
4. **Delivery and plan start:**
   - Delivery requires the pickup code, and 3 failed attempts lock it.
   - Delivery creates the InstallmentPlan.
5. **Deductions and transfers:**
   - A deduction is all-or-nothing.
   - A deduction that fails twice in the month moves the installment to the end of the plan.
   - The third cumulative failure flags the customer and blocks purchases.
   - Only transferred installments accrue the Tayser share.
6. **Monthly transfer and month close:**
   - The monthly transfer covers only deducted installments.
   - It pauses while an AccountChangeRequest is open.
   - A month cannot close with an unapproved batch.
7. **Maker-checker:**
   - The approver must be a different user from the requester.
   - The last active admin of an organization cannot be suspended.
8. **Ledger:** every journal entry balances, and a posted entry is never updated or deleted.
9. **Deadlines** are enforced by scheduled jobs and are idempotent, so re-running one does nothing new.
