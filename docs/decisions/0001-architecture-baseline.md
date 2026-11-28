# ADR 0001: Architecture baseline

Status: accepted, 2026-11-28.

## Context

Tayser V2 has three web portals: Merchant, Bank and Tayser Admin. Mobile apps for the customer and the merchant come later, and drivers have no app (they get SMS). The product moves money and holds personal data (national ID, salary). The full rules are in `docs/spec/rules.md`.

## Decisions

1. **One Laravel application with three portals.**
    - Route groups `/merchant`, `/bank` and `/admin`. Each has its own route file under `routes/portals/`, its own Inertia layout and shell, and its own named-route prefix (`merchant.`, `bank.`, `admin.`).
    - The public root `/` redirects to the sign-in page of the portal the user picks.
2. **Identity.**
    - There is one `users` table for staff of all organizations. Each user belongs to exactly one organization through `organization_type` + `organization_id`, a morph whose aliases are `merchant`, `bank` and `tayser`.
    - Tayser is a single organization row in `tayser_organizations`. This keeps the relationship uniform.
    - A portal middleware (`portal:merchant|bank|admin`) rejects users of another organization type.
    - Customers are **not** staff users. They live in `customers` and authenticate later through the mobile API (Sanctum). Drivers live in `drivers` and have no login.
3. **Roles and permissions** use spatie/laravel-permission in **teams mode**. The team is the organization, so roles are scoped per organization. Code checks permissions and never role names.
    - Seeded roles:
        - Merchant: owner, branch_manager, seller.
        - Bank: manager, activation_officer, collection_officer, system_admin (see `docs/spec/bank-web.md` §1).
        - Tayser: general_manager, operations, finance, risk_compliance, support, content (see `docs/spec/admin-web.md` §1).
    - Branch scoping for merchant staff is enforced in policies and query scopes.
4. **HTTP mode (a):** routes point at actions (`asController()`, `rules()`, `authorize()`). No Precognition. Pages: `asController()` returns `Inertia::render()` and `handle()` returns data.
5. **Database:**
    - Production uses **PostgreSQL**. Tests run on in-memory SQLite, so migrations stay engine-portable: no raw engine-specific DDL without a guard.
    - Every table has a bigint `id` and a ULID `public_id`. Only `public_id` leaves the server.
    - No soft deletes. Statuses are string columns cast to backed enums or state classes. Foreign keys have explicit delete rules.
6. **Domains** live in `app/Actions/{Domain}`, `app/Models`, `app/Enums/{Domain}`, `app/States/{Domain}` and `app/Data/{Domain}`. The domains are:
    - Identity
    - Organizations
    - Customers
    - Activation
    - Catalog
    - Sales (in-store sale sessions)
    - Orders
    - Fulfilment
    - Plans
    - Deductions
    - Transfers
    - TayserShare
    - Ledger
    - LimitIncrease
    - Replacements
    - Risk
    - Governance
    - Messaging
    - Notifications
    - Reports
7. **State machines:** spatie/laravel-model-states for any status with guarded transitions: Order, Delivery, ActivationRequest, LimitIncreaseRequest, Replacement, InstallmentPlan, Installment, DeductionBatch, TayserInvoice, MerchantApplication and AccountChangeRequest. Simple statuses use a backed enum.
8. **Time:** stored in UTC and displayed in `Africa/Tripoli`. Business deadlines are computed in Tripoli time and enforced by scheduled jobs (`routes/console.php`): order auto-reject, document timeout, deduction days 25 and 28, monthly transfer on the 1st, invoice issue, dunning, and limit-request expiry.
9. **Integrations behind interfaces**, with fakes bound in tests and local:
    - `BankGateway`, with manual (Excel export/import) and simulated-API drivers;
    - `SmsGateway`, a log driver until a provider is chosen;
    - `DocumentReader`, the OCR for the commercial register and passport, a manual-entry fallback.
    - **No card payment** in this phase.
10. **Customer-side steps** (order confirmation by code, document upload, accepting the bank salary) are actions with tests. A **local-only customer simulator** page under `/dev/customer` drives them for browser QA and is never registered outside `local`.
11. **Notifications:** Laravel database notifications for staff, plus an SMS channel. Everything is dispatched after commit.
