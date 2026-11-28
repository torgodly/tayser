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
