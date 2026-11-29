# ADR 0003: Governance, audit and sensitive data

Status: accepted, 2026-11-28.

## Decisions

1. **Maker-checker engine** (`Governance` domain).
    - A generic `ApprovalRequest` record holds: organization, type (backed enum), subject (morph), the proposed payload (validated by its type's handler), requested_by, reason, status (`pending`, `approved`, `rejected`, `cancelled`, `expired`), decided_by, decided_at and decision_note.
    - `RequestApproval` creates it. `DecideApproval` approves or rejects it; the approver must be a different user from the requester and must hold the type's approve permission. On approval, the type's handler applies the change in the same transaction.
    - Types:
        - merchant percentage change
        - cash switch change
        - dunning durations change
        - ledger manual adjustment
        - bank limit policy change
        - lifting a customer flag after 3 failures
        - fraud final decision
        - merchant suspension
        - reopening a rejected activation (bank manager)
        - limit increase above the officer's authority (bank manager)
2. **Emergency cash stop.** It applies immediately with no approval, needs a reason, and is audit-logged.
3. **Audit log** with spatie/laravel-activitylog.
    - Every sensitive action is logged from inside the action, recording actor, subject, before and after values, reason, IP and user agent, added in one place.
    - The log is append-only, and each portal can view and export its own organization's log.
4. **Sensitive data.**
    - National ID and salary are masked everywhere by default.
    - `RevealSensitiveField` requires a reason and grants a 5-minute reveal, stored server-side per user and subject. Every reveal is written to the audit log and is visible in Risk.
    - Merchants never receive a salary or national ID.
5. **Authentication** with Fortify, password-based for staff.
    - Sign-in from a new device requires a one-time code (6 digits by SMS, valid 5 minutes, 3 attempts, resend after 45 s).
    - Lockout: 5 failures lock the account for 15 minutes.
    - Session idle timeout per portal: merchant 30 minutes, bank 15 minutes, admin 15 minutes. Work in progress is kept, and the user returns to the same page after signing in again.
    - **No «تذكّرني» (2026-11-29).** The sign-in drawings have a remember-me checkbox, but a longer session would defeat this timeout: a remember cookie silently signs the user back in after the idle sign-out. The control is removed from MW-0.1/B-0.1/A-0.1 and the app never issues a remember cookie (tested). What a returning user keeps is the trusted browser (ADR 0005): no SMS code on a known device.
    - Password reset by phone code. Staff join by invitation only (7-day expiry). The last admin of an organization cannot be disabled.
6. **Tayser never decides financing.** Policies deny Tayser users any approve or reject on customers or limits; they can monitor and escalate. Freezing a fraud suspect is the only immediate Tayser action on a customer.
7. **Security baseline** per `secure-coding`: security headers middleware, a route-coverage test asserting every route has auth and policy, rate limits on sign-in and code endpoints, and files served only through authorized routes.
