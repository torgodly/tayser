# ADR 0002: Money, pricing and rounding

Status: accepted, 2026-11-28.

## Decisions

1. **Storage.**
    - Every amount is an integer column of **dirham** (1/1000 LYD, the ISO 4217 minor unit), named `*_amount`.
    - Rates are stored as integer **basis points**: `rate_bps`, where 20% = 2000.
    - Floats are never used.
2. **Math.**
    - All calculation goes through `brick/money` (`Money::ofMinor($x, 'LYD')`). It is wrapped by `App\Support\Money\Lyd`, which is the only place that knows the currency and the rounding rules.
3. **Display.** Amounts are shown with **2 decimals** and the suffix `د.ل`, as in the design (`4,500.00 د.ل`), with Latin digits. Formatting happens only in `resources/js/lib/format.ts` on the client and in `Lyd::format()` for exports.
4. **Customer prices**, rounded half-up to 2 decimals (the nearest 10 dirham):
    - installment price = merchant installment price × (1 + p);
    - cash price = merchant cash price × (1 + p/2).
5. **Installment schedule.**
    - Installment = customer installment price ÷ months, rounded half-up to 2 decimals.
    - The **last installment** absorbs the difference, so the installments always sum to the price exactly.
    - Only 3, 6 and 12 months are allowed. Each merchant enables a subset and sets minimum and maximum monthly installments.
6. **Tayser share.**
    - Per collected installment: installment × p/(1+p), kept at full dirham precision (rounded half-up to 1 dirham).
    - Per cash sale: cash price × (p/2)/(1+p/2), due when the cash sale is delivered.
    - The monthly invoice is the sum of those shares. Each invoice line is rounded once, and the rounding residue goes to a ledger rounding account.
7. **Snapshots.** At checkout an order line stores `p`, both merchant prices, both customer prices, the plan months and the full installment schedule. A later rate change applies only to new orders.
8. **Ledger.**
    - Every money event posts a balanced double-entry journal: sale, delivery, deduction, failed deduction, transfer, share accrual, invoice, merchant payment and adjustment.
    - Entries are immutable. A correction is a reversing entry, and a manual adjustment needs a reason and second-person approval.

## Worked examples (must pass as tests)

- p = 20%: merchant installment price 3,750.00 → customer 4,500.00 → 12 × 375.00. Share per installment 62.50, merchant net 312.50.
- p = 20%: merchant cash price 3,600.00 → customer cash 3,960.00 → share 360.00.
- November statement: transferred 46,800.00 → share 7,800.00. Cash 19,800.00 → share 1,800.00. Due 9,600.00, paid 6,000.00, remaining 3,600.00.
- Available: salary 2,400.00 × 33% = 792.00, minus a 380.00 loan = 412.00. An order of 375.00 + 30.00 = 405.00 is accepted.
