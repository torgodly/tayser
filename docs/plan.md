# Tayser V2 Web Platform: Master Build Plan

Status: **approved 2026-11-28** (decisions in §9).
Scope: the three web portals in the Laravel app (Merchant Web, Bank Web, Tayser Admin Web) plus the shared backend core. The mobile apps (customer, merchant, driver) come later, but the backend is designed for them from day one.

---

## 1. What we are building (from the Figma file)

Tayser V2 is buy-now-pay-later through payroll deduction. The merchant sells on installments. The customer's bank approves the customer once, deducts each installment from the salary on the 25th (retry on the 28th), and transfers the deducted total to the merchant monthly. Tayser adds its agreed percentage `p` on top of merchant prices, invoices the merchant monthly for its share, and governs policy.

| Portal                    | Screens in Figma | Modules                                                                                                                                                                                                                                                                                                            |
| ------------------------- | ---------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Merchant Web (ويب المحل)  | 325              | MW0 sign-in and onboarding · MW1 home and in-store sale · MW2 products and bundles · MW3 orders · MW4 delivery and drivers · MW5 replacements · MW6 installments and collection · MW7 Tayser dues and accounting · MW8 limit-increase requests · MW9 reports and what-if · MW10 conversations · MW11 settings      |
| Bank Web (بوابة المصرف)   | 155              | B0 sign-in · B1 dashboard, tasks, notifications · B2 activation requests · B3 customers · B4 limit increases · B5 monthly deduction and month close · B6 merchants, transfers, account changes · B7 risk and salary transfer · B8 accounting · B9 reports · B10 chat with Tayser · B11 users, roles, policy, audit |
| Tayser Admin (لوحة تيسير) | 111              | A0 sign-in · A1 dashboard · A2 customers · A3 merchants and onboarding · A4 banks · A5 orders and plans, arbitration · A6 catalog and content · A7 finance and accounting · A8 risk and compliance · A9 reports and what-if · A10 tickets · A11 team, cash switch, policies, audit                                 |

That is **591 screen states**. Many are the same page in another state (empty, error, dialog, drawer), so the real page count is about **150 pages**, built on one shared UI kit. The work also covers 77 user stories across 15 end-to-end journeys (GS0–GS14).

Research digests are in the scratchpad: `discovery/rules.md`, `tokens.md`, `components.md`, `merchant-web.md`, `bank-web.md`, `admin-web.md`.

---

## 2. Core business rules the backend must enforce

1. **Available amount:** 33% of salary minus existing deductions. The bank's figure is the source of truth. Every order checks the sum of new and existing installments against the available amount, and the check runs server-side.
2. **Pricing:**
    - The customer's installment price is the merchant's installment price × (1 + p). The customer's cash price is the merchant's cash price × (1 + p/2).
    - The customer never sees `p` or the merchant's base prices, in the API as well as the UI.
3. **Plans:**
    - Durations are 3, 6 or 12 months.
    - Installment = price ÷ months, rounded, and the last installment absorbs the remainder.
    - The plan starts at delivery, and the first installment is taken on the first deduction day after delivery.
4. **Deductions:**
    - Each deduction is all-or-nothing; a partial deduction counts as failed.
    - First attempt on day 25, retry on day 28.
    - A deduction that still fails moves that installment to the end of the plan. There are no fees.
    - After 3 failures the customer is flagged and new installment purchases are blocked. Lifting the flag takes two people.
5. **Transfers:** the bank pays the merchant once a month, covering only installments actually deducted. It is always one full transfer; the bank never splits money with Tayser.
6. **Tayser share:**
    - Installments: installment × p/(1+p), accrued only on what was actually transferred.
    - Cash sales: price × (p/2)/(1+p/2), due at the sale.
    - The merchant gets a monthly invoice and pays outside the bank system.
    - A reminder goes out at +7 days and installment selling is suspended at +30. Both durations are configurable, and changing them takes two people.
7. **Cash switch:** one global toggle. Changing it takes two people. An emergency switch-off takes effect immediately and is logged.
8. **Delivery:** every handover requires the customer's code; 3 wrong attempts lock it. Drivers have no app: they get the order by SMS and tell the branch the customer's code. On cash orders the driver hands the money to the branch.
9. **Governance:**
    - Maker-checker: a second, different person must approve a change to a merchant's percentage, the cash switch, a ledger adjustment, the dunning durations, the bank's limit policy, lifting a flag, a fraud decision, or a merchant suspension.
    - Limit increases: a bank officer can approve up to 50% of salary; above that a manager decides.
    - Tayser never approves or rejects a customer's financing.
10. **Sensitive data:** national ID and salary are masked. Revealing them requires a reason, lasts 5 minutes, and is written to the audit log.
11. **Ledger:** double-entry with automatic journal entries for every money event. Entries are immutable; corrections are reversing entries. Every sensitive action is audited: who, when, before and after values, and reason.
12. **Deadlines:**

- The merchant replies to an order within 24 h, otherwise it is auto-rejected.
- The bank decides a limit increase within 48 h.
- The customer has 5 days to upload a requested document.
- A replacement must be requested within 7 days.
- A rejected limit request cannot be repeated for 30 days.
- The last admin of an organization cannot be disabled.

---

## 3. Architecture (decisions recorded as ADRs once approved)

- **One Laravel app with three portals:** `/merchant`, `/bank`, `/admin` route groups and their own layouts.
    - One `users` table; each user belongs to exactly one organization (merchant, bank or Tayser).
    - Portal access is enforced by middleware plus policies.
    - Roles are per organization, using spatie/laravel-permission with teams.
- **HTTP mode (a):** routes point at actions (`asController`, `rules()`, `authorize()`), as the kit default. No Precognition.
- **Domain folders** in `app/Actions/{Domain}`:
    - Identity
    - Organizations
    - Customers
    - Activation
    - Catalog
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
    - Governance (approvals, policies, settings)
    - Messaging
    - Notifications
    - Reports
- **State machines** (spatie/laravel-model-states) for order, delivery, activation request, limit request, replacement, plan, installment, deduction batch, invoice and merchant onboarding. Every transition is guarded and tested.
- **Money:**
    - Stored as integer minor units, rounded with brick/money.
    - The percentage `p`, prices and schedule are snapshotted on each order, so a later rate change never alters existing plans.
- **Maker-checker engine:** one generic `Approval` model with `RequestApproval` and `DecideApproval` actions. Every sensitive change goes through it, and the requester cannot be the approver.
- **Time:** stored in UTC and shown in Africa/Tripoli. Deadlines run as scheduled jobs: auto-reject, document timeout, deduction days, dunning.
- **Bank integration:**
    - A `BankGateway` interface with a manual mode, where Excel deduction files are exported and imported.
    - A simulated API adapter for tests.
    - The real bank API slots in later.
- **Customer actions** (confirm order by code, upload documents, accept the salary difference) live in actions now, with tests. The mobile API (Sanctum) comes with the mobile phase.
    - For browser QA in this phase, a local-only _customer simulator_ page lets us drive those steps without the app.
- **Notifications:** in-app (database) notifications for all three portals. SMS goes through a log driver until you pick an SMS provider.

---

## 4. Frontend approach

- **Tokens first**, taken exactly from the Figma variables:
    - colors for light and dark, Thmanyah Sans type scale, spacing, radii, shadows, motion;
    - written into `resources/css/app.css` `@theme`.
- **Kit:**
    - restyle the existing shadcn primitives to the Figma sizes and variants;
    - add the missing primitives;
    - build the Tayser composites: StatusBadge, StatCard, PageHeader, FilterBar, DataTable, Stepper, FileDrop, Timeline, InstallmentPlan, MoneyText, ChatBubble, ApprovalBanner, and others.
    - Every kit component is checked against its Figma screenshot on a local kit preview page.
- **Shells:** an app shell per portal with the exact sidebar, top bar and panel dimensions. It is responsive: sidebar at 1280 and above, a 72 px rail at 1024, a drawer at 768 and below.
- **Pages** are composed only from kit components. They are Arabic-first RTL with English available; every string goes through `t()`, and numbers and money go through `lib/format.ts`. Every async path has its four states: loading, empty, error, success.

---

## 5. Phases and gates

Each phase ends at a **QA gate**: independent reviewer agents audit the work, findings get fixed, and the next phase starts only when the gate passes.

| Phase                        | Content                                                                                                                                                                                                                                                                                                     | Gate                                                                             |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------- |
| **P0 Foundation**            | Toolchain, ADRs, approved packages, Arabic validation messages, auth for 3 portals (password + new-device code, lockout, reset, invites, session timeout), roles/permissions, audit log, maker-checker engine, money helpers, settings, scheduler skeleton, seed data (demo merchants, a bank, Tayser team) | Security review of auth/roles; all tests green                                   |
| **P1 Core domain (backend)** | All entities, migrations, factories, state machines and actions for the rules in §2, sliced by domain, each with Pest tests (happy path, invalid, unauthorized, edge cases). Ledger and share calculations are property-tested against the worked examples in Figma.                                        | Domain review: money correctness, invariants, N+1, authorization matrix per role |
| **P2 UI kit**                | Tokens, fonts, icons, primitives, composites, 3 app shells, kit preview page; each piece screenshot-compared with Figma                                                                                                                                                                                     | Visual QA vs Figma, a11y (keyboard, focus, contrast), RTL check                  |
| **P3 Merchant Web**          | MW0 → MW11, module by module: pages, wiring to actions, browser check of every screen state against its Figma frame, feature tests (Inertia assertions), browser tests for key journeys                                                                                                                     | Module-level QA after each 2–3 modules                                           |
| **P4 Bank Web**              | B0 → B11, same procedure                                                                                                                                                                                                                                                                                    | Same                                                                             |
| **P5 Admin Web**             | A0 → A11, same procedure                                                                                                                                                                                                                                                                                    | Same                                                                             |
| **P6 End-to-end**            | The 15 journeys GS0–GS14 played through all portals, plus the customer simulator. Performance budget, error pages (no blank screen on disconnect or session expiry), 500-free crawl of every route and role, final security review                                                                          | Final QA sign-off                                                                |

**How the team runs:**

- An orchestrated workflow fans out developer agents per domain or module. Each works in its own git worktree and its result is merged and re-verified.
- QA agents run independently with no knowledge of how the code was written: one checks visual fidelity against Figma, one functional behavior in the browser, one security, one code quality against the kit rules.
- I integrate, resolve conflicts, and keep `main-rsda1b` green after every merge.

**Staffing rule (owner instruction, 2026-11-29): every task goes to a specialist in exactly that job.** Specialists never do work outside their role.

| Role                      | Does                                                                                                                                                                                                             | Never does     |
| ------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------- |
| Backend / domain engineer | Models, actions, rules, jobs, ledger, backend tests                                                                                                                                                              | UI             |
| Design-systems engineer   | Tokens, kit components, shells; pixel-matched to Figma                                                                                                                                                           | Business logic |
| Frontend / UI engineer    | Pages from Figma frames using the kit: every state, RTL, responsive, wiring to actions                                                                                                                           | Backend rules  |
| Visual-fidelity QA        | Every screen vs its Figma frame at 2×: spacing, sizes, type, color, radius, icons, alignment, copy. Pixel-level notes.                                                                                           |                |
| UX and interaction QA     | Every flow in a real browser: focus, keyboard, hover, pressed, disabled, loading, empty, error, success, validation messages, transitions, copy clarity, RTL, edge data (long names, large amounts, zero states) |                |
| Accessibility QA          | Labels, roles, contrast, focus order, targets ≥ 24 px, reduced motion                                                                                                                                            |                |
| Security QA               | Auth, authorization, data leaks, abuse                                                                                                                                                                           |                |
| Domain / backend QA       | Money math, state machines, concurrency, PostgreSQL                                                                                                                                                              |                |

QA findings are pixel- and step-precise. Each one names the screen, the element, the expected value (from Figma) and the actual value, and every one is fixed before the next step.

---

## 6. Definition of done for every page

1. It matches its Figma frame: layout, spacing, type, color, icons and copy. It is checked in a real browser at 1440 px, plus 1024 and 768 for the responsive shell.
2. Every designed state is implemented and reachable: empty, loading, error, dialogs, drawers.
3. It is wired to real actions and data, with no hard-coded data.
4. Feature tests cover the page, and its actions have their own tests. Policies are tested per role.
5. No console errors and no 500s. Pint, PHPStan, TypeScript and lint are clean, and the file-size limits from the kit rules are respected.

---

## 7. Known constraints

- **Figma rate limit.** This is the biggest risk. Your Figma account is on a _View_ seat (Starter team) for this file, and the research agents already hit the MCP call limit. A faithful build needs roughly 600+ design reads. See decision D1.
- **Container:** this cloud container has PHP 8.3, and I'm running PHP 8.4 through Docker. Some hosts are blocked: font CDNs (the current Vite build fails on fonts.bunny.net) and Debian mirrors.
- **No real integrations yet** for the bank API, SMS, OCR of the commercial register and passport, or card payment. Each is built behind an interface with a fake implementation until you choose providers.

---

## 8. Defaults I will use unless you say otherwise

These are open questions in the design. I'll take the most consistent reading and list it in an ADR you can review:

- Plans are 3, 6 or 12 months only; each merchant enables a subset, with minimum and maximum monthly installment bounds.
- Deduction: day 25 with a retry on day 28, configured per bank. The merchant transfer is a monthly batch on the 1st.
- "3 failures" counts cumulative failed installments per customer. Lifting the flag takes two people (operations requests, risk approves).
- `p` and prices are snapshotted on each order; a rate change applies to new orders only.
- A cart spanning several merchants becomes one checkout with one sub-order and one plan per merchant. Each merchant accepts or rejects its part independently.
- The Tayser share is computed per installment at full precision. The monthly invoice total is rounded once, and the rounding difference is recorded in the ledger.
- Merchant onboarding: Tayser operations approve the merchant, Tayser verifies account ownership, and the bank confirms the beneficiary. No transfer goes to an unconfirmed account.
- Finance pages in Merchant Web are owner-only. The branch-manager sidebar shown in the design gets read-only finance access if you confirm it.
- The in-store sale link code is valid for 10 minutes. The customer has 30 minutes to confirm.
- The accounting assistant ("ask about any number") is rule-based in this phase: reconciliation alerts, a month-close checklist, and each figure traced to its journal entries. An AI chat is a later decision.

---

## 9. Owner decisions (answered 2026-11-28)

| #                | Decision                                                                                                                                                                                                                                                                                                                                                            |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| D1               | The owner moves the Figma file into the NeaMatrix Dev team (Full seat on Pro) and sends the new link. P2 onward waits for it.                                                                                                                                                                                                                                       |
| D2               | All listed packages approved.                                                                                                                                                                                                                                                                                                                                       |
| D3               | No Thmanyah Sans files: use the closest free font, self-hosted. Chosen: **IBM Plex Sans Arabic** via `@fontsource/ibm-plex-sans-arabic` (400/500/700; Figma's 900 maps to 700).                                                                                                                                                                                     |
| D4               | Money stored as integer **dirham (1/1000 LYD)**, displayed with 2 decimals.                                                                                                                                                                                                                                                                                         |
| D5/D6            | Not answered explicitly. `docs/` is in use, because the kit requires it. Dark tokens and English strings are built because the design defines them, unless the owner says otherwise.                                                                                                                                                                                |
| D7 (2026-11-29)  | Colour contrast: keep **exact Figma colours**; WCAG shortfalls are listed in docs/design-system.md for the designer.                                                                                                                                                                                                                                                |
| D8 (2026-11-29)  | Merchant application: **add the 4 Figma fields** the backend lacked: tax number, owner name, store English name, store phone.                                                                                                                                                                                                                                       |
| D9 (2026-11-29)  | Staff passwords: **minimum 6 characters, no composition rules** (overrides ADR 0005's 12; the new-device SMS code remains the second factor).                                                                                                                                                                                                                       |
| D10 (2026-12-05) | Open policy questions became admin-adjustable settings (`OperationsSettings`, ADR 0006 «Operations settings»), defaults: prepare before the customer confirms a partial order **off**; pickup code **4 digits** (4–8); sellers **may** accept/reject orders; sellers **see** product prices. The general manager changes them at once, audited; no second approval. |

### Original questions

**D1. Figma access (blocking for page fidelity).** Your seat on this file is "View" on a Starter team, and the Figma MCP limits that heavily. Options:

- (a) Move or duplicate the file into **NeaMatrix Dev**, where you have a Full seat on Pro. _(Recommended)_
- (b) Upgrade the seat on the current team.
- (c) Export every web frame as PNG plus the dev-mode specs, and I build from those. This is lower fidelity.

**D2. Packages.** Each is pre-vetted in the project's package catalog:

- Backend:
    - `laravel/fortify` for sign-in, reset and new-device codes;
    - `spatie/laravel-permission` for roles per organization;
    - `spatie/laravel-activitylog` for the audit log;
    - `brick/money` for money math;
    - `spatie/laravel-model-states` for state machines;
    - `spatie/laravel-medialibrary` for documents, receipts and product images;
    - `maatwebsite/excel` for deduction files, imports and exports;
    - `propaganistas/laravel-phone` for Libyan phone validation;
    - `spatie/laravel-settings` for the cash switch, dunning durations and policies.
- Dev-only:
    - `laravel-lang/lang` for Arabic validation messages;
    - `pestphp/pest-plugin-browser` for browser tests.
- Frontend:
    - `@hugeicons/react` and `@hugeicons/core-free-icons` (the design's icon set; replaces lucide);
    - `recharts` (shadcn Chart) for dashboards;
    - `react-day-picker` and `date-fns` (shadcn Calendar) for date filters;
    - `input-otp` for code inputs;
    - `@tanstack/react-table` for sortable or selectable tables;
    - `@testing-library/react` and `user-event` (dev) for component tests.
- Later, decided when needed: `spatie/laravel-pdf` for invoice and statement PDFs (Arabic needs a Chromium driver on the server), and `laravel/reverb` only if polling is not enough.

**D3. Font.** The design uses **Thmanyah Sans**, which is not on any public CDN. Please send the font files (woff2, weights 400/500/700/900) and confirm the web license. Until then I'll use IBM Plex Sans Arabic, self-hosted, as a stand-in.

**D4. Money precision.** The Libyan dinar has 3 decimals (1 LYD = 1000 dirham), but the design shows 2. I recommend storing amounts as integer **dirham (1/1000)** and displaying 2 decimals as designed; installments are computed to 2 decimals as in the rules. Confirm, or choose to store 2-decimal amounts.

**D5. A `docs/` folder** in the repo for this plan, ADRs, the design-system map and the domain spec. The kit expects one; it is a new top-level folder, so it needs your OK.

**D6. Dark mode and English.** Figma defines dark-mode tokens and the merchant settings page has a language switch. I recommend building both: light/dark toggle in settings, Arabic default, English complete.
