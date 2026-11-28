# Authorization

Contents: [Rules](#rules) · [Authorization matrix](#authorization-matrix-template) ·
[Object level (IDOR)](#object-level-idor--bola) · [Property level](#property-level) ·
[Tenant isolation](#tenant-isolation) · [Admin and staff surfaces](#admin-and-staff-surfaces) ·
[Maker-checker](#maker-checker-four-eyes) · [Checklist](#checklist)

Where the check lives in code (action hook vs inside the action, policies in one place):
[backend-architecture](../../backend-architecture/SKILL.md), "Authorization per action".
This file covers *what* to check.

## Rules

1. **Deny by default.** A new route, action, or field is inaccessible until a policy allows it.
2. **Authorize every use case**, including reads, exports, downloads, search, and
   autocomplete. Queries leak data as much as writes change it.
3. **Authenticated ≠ authorized.** Being signed in proves identity, not permission.
4. **Server only.** Hidden buttons, disabled fields, and client route guards are UX, not
   security. The server checks again on every request.
5. **Derive, don't accept.** Owner ID, tenant ID, role, status, price, and limits come from
   the server session and database, never from the request body or query.
6. **One place for each permission.** Policies/abilities; actions call them. No copied
   `if role == 'admin'` checks.
7. **System actors are explicit.** Jobs and schedulers run without a user. Do not fake one.

## Authorization matrix template

Write it in the plan for each Tier 2 feature; the full matrix becomes policy tests
(`testing-strategy`: every role × every ability).

```markdown
| Ability \ Role       | Guest | Customer (own) | Customer (other) | Cashier | Merchant owner | Bank staff | Admin |
|----------------------|-------|----------------|------------------|---------|----------------|------------|-------|
| view transfer        | ✗     | ✓              | ✗ 404            | ✗       | ✓ own merchant | ✓ audited  | ✓     |
| create transfer      | ✗     | ✓ step-up > X  | —                | ✗       | ✗              | ✗          | ✗     |
| refund order         | ✗     | ✗              | —                | ✗       | ✓ own merchant | ✗          | ✓ 4-eyes |
| export customers     | ✗     | ✗              | —                | ✗       | ✓ audited      | ✓ audited  | ✓     |
```

Mark conditions in the cell (`own merchant`, `step-up`, `audited`, `4-eyes`). Every ✗ that a
real user could attempt gets one endpoint test.

## Object level (IDOR / BOLA)

Broken object level authorization is the top API risk: the attacker changes an ID.

| Do | Don't |
|---|---|
| Load through the owner: `actor.wallets.find(id)`, `merchant.orders.find(id)` | `Wallet.find(request.id)` then render |
| Nest route bindings and scope child to parent (e.g. Laravel `scopeBindings()`) | Trust that `/merchants/{m}/orders/{o}` means `o` belongs to `m` |
| Answer **404** for records outside the actor's scope (hides existence) | 403 that confirms the record exists |
| Check the policy even after scoping when roles inside the scope differ | Assume "same tenant" means "allowed" |
| Use non-sequential public IDs (ULID/UUID) where counts or enumeration leak business data | Treat random IDs as access control: they are not |

Apply the same rules to: file downloads, signed URLs, background exports, notifications,
websocket channels, search results, and bulk endpoints (`ids[]=1,2,3` → check every ID).

## Property level

- **Writes:** each role has an allow-list of writable fields. `status`, `balance`, `role`,
  `tenant_id`, `is_verified`, `limit` are never writable from a user form.
- **Reads:** each response or page prop uses a per-role transformer or resource. Never
  serialize a whole record: it leaks hidden columns and future columns.
- Test both: an unexpected field in the payload is ignored, and a refused field is absent
  from the response.

## Tenant isolation

Pick one model per project and record it as a decision.

| Model | Isolation control | Risk to test |
|---|---|---|
| Shared tables + tenant column (default) | Tenant ID on every tenant-owned table, a global query scope, policies, and composite unique indexes that include the tenant | A query or job that bypasses the scope (raw queries, `withoutGlobalScopes`, background jobs with no tenant context) |
| Schema or database per tenant | Connection switched per request or job by a vetted package | A job or cache key running against the wrong tenant |

Rules for both:
- Resolve the tenant from the authenticated session or a verified domain, never from a
  request parameter alone.
- Cache keys, file paths, queue payloads, search indexes, and rate-limit keys include the tenant ID.
- Background jobs carry the tenant ID explicitly and restore the tenant context before work.
- High assurance: composite foreign keys `(tenant_id, parent_id)` make a cross-tenant link
  impossible in the database ([tenancy columns](../../database-design/references/modeling.md#tenancy-columns)).
- Cross-tenant admin views are separate, read-mostly, audited endpoints. They never relax
  the scope on customer-facing routes.

## Admin and staff surfaces

- Separate route group and policies (function-level authorization). Never one controller that
  switches on `isAdmin()`.
- MFA required, shorter idle timeout, optional network restriction (VPN or IP allow-list).
- Least privilege: split "admin" into abilities (view customers, adjust limits, approve
  payouts, manage staff). Avoid a god role; if one exists, keep it to break-glass accounts.
- Every write and every sensitive read (viewing full PII, exports) writes an audit entry with
  actor, target, reason, and before/after values.
- Staff cannot change their own roles or limits, approve their own requests, or delete audit logs.
- Data shown in admin panels comes from users: encode it (stored XSS crosses privilege levels).
- Role and permission changes take effect immediately: revoke cached permissions and sessions.

## Maker-checker (four eyes)

Use for: payouts above a threshold, manual balance adjustments, limit increases, account
unblocking, fee changes, staff role grants, and bulk operations.

1. The maker creates a *pending request* (an immutable record of the intended change).
2. A different user with the approving ability approves or rejects it. The database or
   domain rule enforces `approver_id ≠ maker_id`.
3. Only approval executes the change, through the same action that performs it normally.
4. Requests expire. Every step is audited. Editing a pending request resets approvals.

## Checklist

- [ ] Records loaded through the actor's or tenant's scope; out-of-scope → 404
- [ ] Writable and readable fields allow-listed per role
- [ ] Tenant context carried into jobs, caches, files, and search
- [ ] Admin routes separated, MFA-protected, audited; no self-approval or self-role-change
