# ADR 0006: Phase 1 domain decisions

Status: accepted, 2026-11-28 (Phase 1). Each domain slice records the choices it made where the specs and earlier ADRs are open, in its own section.

## Ledger and Tayser share (Ledger, TayserShare)

1. **Books and chart.**
    - A book is an organization: `book_type`/`book_id` reference the `organizations` registry, like every other organization morph (ADR 0005).
    - The chart is a backed enum, `LedgerAccountCode`. In each four-digit code the first digit is the class (1 asset, 2 liability, 4 revenue, 5 expense) and the second is the book (1 merchant, 2 bank, 3 Tayser), so a code is unique across charts.
    - `OpenLedgerBook` creates a book's accounts lazily on first posting, idempotently. `LedgerDemoSeeder` opens every demo book.
    - Account names are stored in Arabic and English, taken from `lang/{ar,en}/ledger.php`. Ledger enum labels live in that domain file, not in a shared `enums.php`, to avoid merge collisions.
2. **Postings per event** (`LedgerPostings`, pure functions):
    - **Sale and delivery (merchant).** A sale posts Dr customer receivables / Cr sales awaiting delivery. Delivery moves that amount into installment or cash revenue, so a cancellation before delivery is a reversal of the sale entry.
    - **Deduction.**
        - Merchant: Dr receivable from bank / Cr customer receivables.
        - Bank: Dr customer accounts / Cr deduction clearing.
    - **Failed deduction.** No money moves.
        - The merchant reclassifies the installment to overdue receivables.
        - The bank records it on a memorandum pair: 1291 installments in arrears and 2291 arrears contra. This feeds the bank's arrears aging (R8.3).
        - A later successful deduction with `recoversArrears` clears both.
        - The idempotency key is the month, so a failure is posted once per month.
    - **Transfer.**
        - Merchant: Dr bank account / Cr receivable from bank.
        - Bank: Dr deduction clearing / Cr payable to merchants (the merchant's account at the bank).
    - **Share accrued.**
        - Merchant: Dr Tayser share expense / Cr accrued share (not yet invoiced).
        - Tayser: Dr unbilled share receivable / Cr installment or cash share revenue.
    - **Invoice.** It moves the accruals from unbilled to invoiced. The difference between the invoice and the accruals goes to each book's rounding account: 5119 for the merchant, 4319 for Tayser.
    - **Merchant payment.**
        - Merchant: Dr Tayser share payable / Cr bank account (or cash on hand).
        - Tayser: Dr cash and banks / Cr receivable from merchants.
    - **Cash.**
        - Collection by a driver: Dr cash with drivers (driver as counterparty) / Cr customer receivables.
        - Collection at the branch: Dr cash on hand instead.
        - Handover to the branch: Dr cash on hand for the amount received, Cr cash with drivers for the amount expected. A shortage or surplus goes to driver cash differences (5112).
3. **Idempotency** is per book, event type, source and an idempotency key (default `default`).
    - One event may post in two books, so the book is part of the key.
    - The key tells apart repeated events on the same source, such as failures in different months.
    - Replaying with a different amount throws instead of passing silently.
4. **Reversals.**
    - `ReverseJournalEntry` posts the mirror entry as event `reversal`, with the original as its source and `reversal_of` unique. It is idempotent: a second call returns the existing reversal.
    - A reversal cannot itself be reversed.
    - Statements count a reversal together with the event it reverses, so a reversed payment no longer counts as paid.
5. **Manual adjustments.**
    - A thin append-only `ledger_adjustments` row is the approval subject. This is needed because the engine allows only one pending request per subject: B-8.0 shows two adjustments waiting at once. It is also the posted entry's source.
    - The adjustment's lines (or the entry to reverse) live in the approval payload.
    - Bank: the collection officer (`bank.accounting.adjust`) proposes and the manager (`bank.accounting.approve_adjustment`) approves.
    - Tayser: finance (new `admin.ledger.adjust`) proposes and the general manager (new `admin.ledger.approve_adjustment`) approves.
    - Merchant books take automatic entries only (rules.md R8.1). Merchant finance is owner-only, so a maker-checker pair inside a merchant does not exist.
    - Adjustment lines carry an optional description but no counterparty yet. Per-customer sub-lines (B-8.1) are deferred to the bank accounting UI phase.
6. **Statement of the Tayser share.**
    - Due for a month is the month's accruals, by Tripoli date `accrued_on`. Each line (installments, cash) is rounded once to 2 decimals, as the invoice will be.
    - Paid comes from every payment before `asOf`, applied to the oldest month first (FIFO). Unpaid earlier months make up "overdue from previous months"; an overpayment is an unapplied credit.
    - The sources are contracts: `ShareCharges` (bound to `AccruedShareCharges`) and `SharePayments` (bound to `LedgerSharePayments`, which reads Tayser's book). The invoices and payments wave rebinds them without touching the statement.
7. **Traceability.** Every figure is a `LedgerFigure`: book, accounts, period, counterparty and events. `TraceLedgerFigure` returns its journal lines with their entries and sources, in the viewer's own book. The merchant traces its accrued payable, Tayser its unbilled receivable.
8. **Access.**
    - Books: merchant `finance.view`/`finance.export` (owner), bank `accounting.view` (collection officer and manager), Tayser `finance.manage` and `ledger.export`.
    - Another organization's book answers 404.
    - Tayser does not read merchant or bank books; it sees merchants' share statements.
9. **Read models.**
    - Running balances use a window `sum() over (...)` in the database, so every page is exact. Aging is FIFO per counterparty, bucketed by Tripoli days.
    - Exports put amounts as plain decimals. The Excel writer stores them as numeric cells; the ledger itself never uses floats.
    - Exports are audited (`ledger.exported`).
10. **Share accrual** stores `rate_bps` from the caller, the order's snapshot (ADR 0002 §7), not the merchant's current rate. `accrued_on` is the Tripoli date of the transfer or delivery.
11. **Deferred.**
    - Demo journal entries: the business records that should be their sources (installments, orders, transfers, payments) do not exist yet. The domains that own them seed through `PostLedgerEvent`.
    - No HTTP routes or pages; these come with the UI phase.

12. **QA fixes (wave 1 review).**
    - **Reversing a share accrual.** `ReverseShareAccrual` reverses the accrual's `share_accrued` entries in both books (through `ReverseJournalEntry`) and writes an append-only `share_accrual_reversals` row, one per accrual; the accrual itself is never updated. `AccruedShareCharges` (so the statement and, later, invoices) skips reversed accruals. Idempotent: a second call returns the existing mark. Called by the transfer and delivery domains.
    - **Replays with different terms throw.** `AccrueTayserShare` for a source already accrued returns the accrual only when merchant, sale type, base and rate match; otherwise it throws `LogicException`, like `PostJournalEntry` (§3).
    - **Re-runnable triggers.** The append-only trigger functions are created with `CREATE OR REPLACE FUNCTION`, because `migrate:fresh` drops tables but not functions on PostgreSQL; `down()` drops them.

## Customers, Activation and bank limit policy

1. **Bank file.** Activation matches against `bank_customer_records` (the bank's KYC and salary file, keyed by bank and national-ID hash) behind the `BankCustomerDirectory` contract. API banks sync it and manual banks import it later; a live API driver can replace the stored one per bank.
2. **Match outcomes**, most blocking first: `not_bank_customer`, `name_mismatch`, `data_mismatch` (account number), `joint_account`, `salary_mismatch`, `matched`. Activation is refused for the first three, and for a joint account unless the salary is paid in the customer's own name (B2-06). Names are compared after Arabic spelling normalisation (hamza forms, taa marbuta, alef maqsura). Employer and phone differences are shown but never block.
3. **Bank not a partner** (unknown code or suspended bank) refuses the submission itself with `bank_not_partner`; no request is created, because no bank can decide it.
4. **Salary difference (GS2-04).** The officer approves on the bank's salary; the request goes to `awaiting_customer` with the decision clock paused. The customer accepts (activation completes, recorded as the officer's decision) or corrects the declared salary (the request is matched again and returns to the same officer, clock resumed). No deadline is set for the customer's answer (none in the specs).
5. **Deadlines.** The 24-hour decision clock pauses in `awaiting_document` and `awaiting_customer`; resuming moves `due_at` by the pause. Documents are due 5 calendar days later in Tripoli time (stored UTC). An expired document returns the request to the officer, who rejects it as `incomplete` or extends once by 2 days. Overdue requests are escalated once to the bank managers (`activation:escalate-overdue`) and stay decidable.
6. **Assignment.** Claiming needs `bank.activations.review` and works only while nobody holds the request; assigning or reassigning needs the new `bank.activations.assign` (the manager). Only the assignee decides. "Ask for it to be moved to me" (B2-08) is deferred.
7. **Reopen (maker-checker).** An activation reviewer of the bank proposes (`ActivationReopen` approval, subject = the request); a bank manager with `bank.activations.reopen` approves; the 7-day window is checked when proposing and again when applying. It returns to the same officer with a new 24 hours.
8. **Monthly capacity.** `customers.available_amount` is the bank-granted monthly limit: bank salary × ratio − deductions already on the account (`existing_deductions_amount`, from the bank file, excluding Tayser plans), never below zero and rounded down to the dirham. Ratio: `none` = 100%; `fixed_ratio` and `bank_decides` = the customer's own `limit_ratio_bps` (set later by limit increases) or the bank's base ratio. `CustomerCapacity::available()` subtracts the Plans domain's `CommittedObligations` (null implementation until then) and open `capacity_holds`. Holds lock the customer row, are one per holder (morph) and refuse with `over_limit`.
9. **Limit policy change** is proposed by the bank manager and approved by the bank's system administrator (`BankLimitPolicyChange`, subject = the bank). On approval every customer of the bank with a bank salary (active, suspended or frozen) is recalculated in the same transaction, audited and texted; the B-11.1 copy "applies on salary update" is overridden by GS12-01 and the brief. Manager maximum (POL-0007) is not stored; limit increases own it.
10. **Salary updates** come from the customer or the bank's salary file (`source`), one pending per customer. The bank may confirm with its own figure, which wins. Rejection needs a reason.
11. **Suspension.** Reasons from B-3.3; `other` needs a note; `account_hold` and `fraud_suspected` alert Tayser users holding `admin.risk.manage`. Refused while `DeductionActivity::isRunningFor()` (null implementation: never). Open orders are cancelled by the Orders domain listening to `CustomerSuspended` (after commit). Reinstating recalculates the limit under the current policy.
12. **Customer state machine** (spatie model-states, though not in ADR 0001 §7): registered → pending_activation → active | rejected; rejected → pending_activation; active ⇄ suspended; active/suspended → frozen → active (Risk owns freezing).
13. **Sensitive data.** National ID and account number are encrypted at rest, the national ID looked up by an HMAC (app key) hash; submission snapshots and bank records on requests are `encrypted:array`. Salaries stay plain integers (needed for formulas and salary-band reports) and are masked on presentation. Reveal: own bank and any Tayser user with the reveal permission; merchants never.
14. **Customer SMS are in Arabic** (customers have no locale yet). Staff alerts are database notifications.
15. **Documents** are stored on the private `local` disk (path on the row), PDF/JPG/PNG up to 10 MB; medialibrary was not used to avoid a shared `media` migration in parallel work.
16. **Labels** live in per-domain lang files (`lang/{ar,en}/activation.php`, `customers.php` under `enums`), following the existing per-domain convention instead of a shared `enums.php`.
17. **Policies** are `CustomerPolicy` and `ActivationRequestPolicy` (auto-discovered names). Tayser may view (with `admin.customers.view`) but every decision ability denies it; another bank or a merchant gets 404.
18. **QA fixes (wave 1 review).**
    - **One bank per customer.** `CompleteActivation` binds the customer to the bank of the request it completes. A reopen is refused with `customer_changed_bank` (when proposing and when applying, on the locked customer row) once the customer has applied to another bank since the rejection. Only `SubmitActivationRequest` moves `customers.bank_id`.
    - **Freeze keeps the suspension** (amends §12). `customers.status_before_freeze` records active or suspended; clearing the freeze returns only there (frozen → active or frozen → suspended, transition classes `FreezeCustomer` and `ClearCustomerFreeze`).
    - **Assignee checked on the locked row.** Activate, reject, request a document and extend re-authorize `decide` after locking (`LockedActivation::decidableBy`), so a request reassigned meanwhile is refused.
    - **Deductions refreshed** (amends §8). `RecalculateCustomerAvailable` reloads `existing_deductions_amount` from `BankCustomerDirectory` on every recalculation (salary update, policy change, reinstatement); without a record on file the stored figure stays.
    - **Activation uses the current policy.** `CompleteActivation` recomputes the available amount under the bank's policy at completion, so a customer accepting the bank's salary after a policy change gets the new policy.
    - **Policy change recalculated after commit** (amends §9). The approval commits the policy and audit only; `RecalculateBankCustomerLimits` then runs as queued chunks of 200 by id, each customer in its own locked transaction, texted after that commit, the next chunk queued by the previous one. Idempotent.
    - **Holds.** Holding again for a holder with a different amount throws `LogicException`. `AdjustCustomerCapacityHold` (and `CustomerCapacity::adjust()`) changes an active hold: lowering always succeeds, raising needs the difference available (`over_limit`), no active hold refuses with `no_active_hold`.
    - **Lock order.** Document expiry locks the request, then the document, like upload and extend.
    - **Hidden attributes.** Salary-derived and personal fields (available amount, deductions, ratio, phone; the request's approved salary and available amount; salary update amounts; the bank file's name, phone and deductions; hold amounts; document file names) are `#[Hidden]`.
    - **Search** uses `ContainsText` (lower() on both sides, explicit `ESCAPE`), the same on PostgreSQL and SQLite; activation lists filter the bank through the relationship.

## Catalog

1. **Category payment ways.** `categories` keeps `installments_allowed` (domain.md) and adds `cash_allowed`; `cash_only` is derived (`! installments_allowed`). This expresses all three cases the specs name (both, cash-only per A-6.2, installment-only per the brief) without an invalid boolean pair; at least one is required.
2. **Cash-only needs no second approval** (admin-web.md §1.2 lists it as a single confirm). It applies at once, is audited with a reason, and every store with products in the category is notified. While the cash switch is off for a store, a cash-only category's products disappear from the customer app.
3. **Cash availability per store** = `CashPurchaseMode::All`, or `SelectedMerchants` with `merchants.is_cash_enabled`. `Off` hides every cash price (omitted from the payload, not null).
4. **Customer quote.** `CustomerPriceQuote` holds only customer amounts. A plan is offered when its months are in the store's offered set and the product's allowed set and its regular monthly installment lies within the store's min/max (the last, absorbing installment is not bound-checked). No surviving plan, a cash-only category, or `installment_selling_suspended_at` ⇒ no installment price. The featured plan (RP.2) is the longest one.
5. **Customer presenter** (`CustomerProductView`) is allow-listed. Compare-at is left out (it is a merchant price, and the spec does not say how to mark it up), and stock is shown as `in_stock` only. Product and variant models also `#[Hidden]` their merchant price columns.
6. **Merchant sales terms** (`offered_plan_months`, `min_installment_amount`, `max_installment_amount`) were added to `merchants` by a Catalog migration because pricing needs them. Null means "all of 3/6/12" and "no bound". The Organizations slice should own their editing and must not re-add the columns.
7. **Product lifecycle** (spatie states): draft → published, draft → archived, published → archived, archived → published (the restore). Publishing re-runs the pre-publish review: at least one image, an active category, the price the category needs, at least one plan (installment categories) and open cash (cash-only categories). It is not a Tayser approval. A store that is not active yet can publish; customers see the products after activation.
8. **Large price change** (> 30% on either merchant price) refuses with `large_price_change` unless the caller confirms. Exactly 30% does not warn.
9. **Names are unique per store**, because the Excel import matches existing products by name (MW-2.3).
10. **Stock** has a row per variant and branch with `quantity`, `reserved` and an `is_available` toggle. Every change goes through `StockLedger`, which locks the row and writes a `stock_movements` row unique on (stock, type, reference), so calls from Orders are idempotent per reference. Commit needs a prior reservation. "Low" means fewer than 3 available, and a product with no stock rows counts as out of stock.
11. **Bundles.** There are at most 3 active per store, counted under the merchant row lock. Items are 2–5 distinct, non-archived products of the store. An active bundle auto-stops when an item sells out (across all branches), is archived or is hidden by Tayser. An auto-stopped bundle resumes on restock only if the store has fewer than 3 active, and a bundle the merchant stopped by hand never resumes. This is driven by the `ProductSoldOut` and `ProductRestocked` events (after commit) and the `RefreshBundlesOfProduct` listener. A bundle allows a way of paying only when every item's category allows it.
12. **Import.** Columns are English snake-case keys: `name, sku, category, installment_price, cash_price, quantity, plan_months, description`. The category is given by its Arabic or English name, and an empty `plan_months` means the store's offered set. The import covers one branch per file. Each row is applied in its own savepoint. New products are created as **drafts**, because they have no image and the publishing conditions require one. Existing products keep their status; their prices, plan months and description are updated and their quantity is set. The import fails (and nothing changes) for an unreadable file, missing required columns, no rows, or no valid row. Otherwise it completes, or ends as partial with per-row errors plus an `.xlsx` errors file. The processing job is a no-op unless the import is still `processing`.
13. **Moderation.** The new `admin.catalog.moderate` permission (content, operations and the general manager) hides and unhides products, hides questions and dismisses reports; `admin.catalog.manage` (content) manages categories. Hiding closes the product's open reports as `hidden`. Hiding needs only a single confirmation. Merchants hide questions with `products.manage`; answering needs `conversations.use`, which sellers have.
14. **Customers are referenced by morph** (`asker`, `reporter`) through the `App\Models\Contracts\Shopper` contract (`shopperDisplayName()`). The Customers domain's `Customer` must implement it. The public Q&A shows only the stored abbreviated name. `ProductQuestionAnswered` is dispatched for the Customers/Notifications domain to tell the asker.
15. **Banners.** Status is draft, published or withdrawn; "active" and "expired" come from the schedule. The reference `BN-nnnn` is derived from the id. Publishing needs an image (at least 1200×400) and a schedule that has not ended. A banner with cities shows only to customers in those cities.
16. **Files.** Product images, banner images and import files are stored with medialibrary on the private `local` disk with random file names. Images must be JPEG, PNG or WebP, at most 5 MB. `ShowProductImage` serves the images of a customer-visible product to anyone, and any other product's images only to staff who may view that product.
17. **QA fixes (wave 1 review).**
    - **Stock references** (amends §10). A release or commit takes at most what its own reference still holds reserved (reserve − release − commit under that reference), otherwise `nothing_reserved`. A reference that was released or committed is closed: reserving under it again refuses with `stock_reference_closed`; a new reservation needs a new reference. `ReserveStockItems` reserves a multi-item order all or nothing, locking rows in branch stock id order.
    - **Import price guard** (amends §12). A row moving a merchant price by more than 30% is refused with a per-row message naming both prices, unless the upload was confirmed for large changes (`product_imports.confirm_large_price_changes`). Price changes by import are audited as `ProductPricesChanged`, like `UpdateProduct`.
    - **Variant of another product** throws `ModelNotFoundException` (still 404) instead of `abort()` inside the action.
    - **Database checks and indexes.** `merchants` checks min installment ≤ max installment when both are set (a constraint on PostgreSQL, triggers on SQLite). New indexes: products (status, published_at) for the customer feed, products (merchant_id, updated_at) for the merchant list, stock_movements (branch_stock_id, reference).
    - **Last installment** stays unchecked against the store's bounds (§4): the regular installment is rounded half-up to 0.01, so the last one differs from it by at most (months − 1) × 0.005 LYD (0.06 LYD over 12 months). The bounds are the store's selling terms, not a credit limit; capacity is checked separately by the hold.
