# ADR 0005: Organizations, permissions, sign-in and governance mechanics

Status: accepted, 2026-11-28 (Phase 0). Extends ADR 0001 and ADR 0003 where they are silent.

## 1. Organizations and permission teams

- **Registry with a shared key.** `organizations` (id, type) is a registry. `tayser_organizations`, `banks` and `merchants` use the registry row's id as their own primary key (`foreignId('id')->primary()->constrained('organizations')`), created by the `IsOrganization` model concern. Organization ids are therefore unique across types.
- **Team = organization id.** spatie/laravel-permission runs in teams mode with `team_id` = that id. The package's tables stay as published (no string team key, no edited migration). `users.organization_id` (the ADR 0001 morph) also references `organizations`, so the morph has a real foreign key.
- **Roles are global templates** (`team_id` null) named `{portal}.{role}` (`merchant.owner`, `bank.manager`, `tayser.general_manager`); assignments carry the user's organization as team. A role cannot be assigned outside its portal.
- **Reads are scoped by the user, not by a global.** `HasOrganizationRoles` overrides `roles()`/`permissions()`: a loaded user filters by its own organization; eager loading (built on a blank model) relies on the invariant that assignments are only written through `assignStaffRole()` with the user's own team. `$user->can()` is thus correct in HTTP, queues, commands and tests, and the `portal:*` middleware still sets the global team for the request.
- **Permission catalogue** = backed enums per portal (`MerchantPermission`, `BankPermission`, `AdminPermission`), values prefixed by portal. `SyncPermissionCatalogue` (idempotent, run by `PermissionCatalogueSeeder` in every environment) creates permissions and gives each role exactly its enum list. Code checks permissions, never role names. Tayser has no customer or limit decision permission (ADR 0003 §6); merchants have no reveal permission.
- **Role sets** follow the specs' §1 tables. Where the specs are open: merchant finance is owner-only (plan §8); the bank `system_admin` approves limit policy and manages users; bank and Tayser "reveal" is granted to the roles the specs name.

## 2. Sign-in (Fortify as the engine)

- Fortify provides the sign-in pipeline (`authenticateThrough`), `AuthenticatedSessionController` and the `LoginResponse`/`LogoutResponse` contracts. `Fortify::ignoreRoutes()` and no Fortify feature is enabled: Tayser registers one route set per portal (`routes/portals/auth.php`, required by each portal file) and runs its own phone flows.
- **HTTP-mode exception.** Logging in, regenerating sessions and holding pending steps in the session need the guard and session, which actions may not touch (arch rule). These endpoints are thin controllers in `App\Http\Controllers\Auth` with Form Requests, mirroring Fortify's own controllers; every rule lives in an action (`AuthenticateStaff`, `IssueOtpChallenge`, `VerifyOtpChallenge`, `TrustDevice`, `RequestPasswordReset`, `ResetPassword`). All other routes stay action routes (mode a).
- **Lockout** is stored on the user (`failed_sign_in_attempts`, `locked_until`): 5 failures lock 15 minutes, audited, administrators notified. Messages state the remaining attempts as designed. Unknown numbers get the same messages, a cache-based mirror of the lockout and a dummy hash check, so the form never reveals registered numbers. Credentials are checked before status and portal.
- **New device = mandatory second factor.** A trusted device is a random 64-character token in a long-lived encrypted, http-only cookie; only its SHA-256 is stored. Any other browser gets a 6-digit SMS code (5 minutes, 3 attempts, resend after 45 s, a new code invalidates the previous one, re-submitting the password within 45 s reuses the code). Confirming trusts the device and notifies the administrators. This is the "2FA mandatory for all" of the specs.
- **Remember me** does not create a persistent authentication cookie: it would defeat the 15/30-minute idle timeouts. The design's checkbox will remember the phone number on the device (UI only, Phase 3).
- **Idle timeout** is enforced server-side per portal (`portal.idle`): the session is ended, the URL is kept as intended and the user returns to it after signing in, but only inside the same portal. The client reloads after the timeout (`useIdleSignOut`) and keeps non-secret form input in sessionStorage (`readFormDraft`/`useSaveFormDraft`).
- **Password reset by phone**: phone → code → new password within 10 minutes of the code. Unknown or inactive numbers see the same pages. A reset unlocks the account, ends every session, forgets every trusted device and notifies the administrators.
- **Passwords**: 12–64 characters, no composition rules, breached passwords refused in production. The 15-character floor of `secure-coding` applies without MFA; the new-device code is the second factor here.
- **Invitations**: 7-day single-use links (ADR 0003; the bank and admin specs also mention 48 h, the ADR wins). Inviting creates the user as `invited` with no password; re-inviting a still-invited number retires older links. Merchant staff below owner need a branch inside the inviter's merchant (and branch, for a branch manager).
- **Last administrator**: administrators are the active users holding their portal's `users.manage` permission. `SuspendUser` recounts them under row locks, so even two administrators suspending each other at once leave one. Nobody can suspend themselves.

## 3. Governance

- `ApprovalRequest` adds `current_values` (the values the proposal replaces) to the ADR 0003 fields, so the trail shows before and after. A partial unique index allows one pending request per organization, type and subject. Requests expire after 7 days (`governance:expire-approvals`, hourly, idempotent).
- Each type has a payload DTO (`App\Data\Governance`) and an `ApprovalHandler` adapter (`App\Support\Governance`): propose and approve permissions, current values, validation, and `apply()`, which calls the action that makes the change inside the decision's transaction. Phase 0 ships the cash switch and the dunning durations; later phases add the rest of ADR 0003's list.
- The emergency cash stop also cancels pending cash-switch proposals, so a stale proposal cannot silently reopen cash.
- **Audit**: spatie/laravel-activitylog, log `audit`, model `AuditEntry` (updates and deletes refused). Each entry stores organization, reason, before and after; IP address and user agent are added in one place (`AppServiceProvider::configureAudit`, fed by `CaptureAuditContext` through hidden Laravel Context, which also reaches queued jobs). Retention pruning is not scheduled.
- **Sensitive reveal**: a `SensitiveReveal` row per user, record and field, 5 minutes; `PresentSensitiveValue` returns the masked or revealed value. Scoping a bank's reveals to its own customers comes with the Customer model (Phase 1).

## 4. Other choices

- **Money**: `Lyd` and `Rate` (exact fractions, so p/2 never rounds). Limit portions such as 33% of a salary round **down** to the dirham (ADR 0002 is silent; rounding down never grants more than the policy).
- **SMS**: `SmsGateway`; the `log` driver writes to `storage/logs/sms.log` and refuses to run in production; tests use the in-memory `array` driver.
- **Rate limits**: every web route runs `throttle:web`; sign-in (`login`), code checks (`otp-verify`), code sending (`otp-send`), invitations and governance writes have their own limiters.
- **Morph aliases**: organization, merchant, bank, tayser, branch, user, invitation, trusted_device, otp_challenge, approval_request, sensitive_reveal, audit_entry.
- **Merchant status** is a backed enum until Phase 1 adds its state machine on the same column.
- **Arabic framework strings** are generated from `laravel-lang/lang` data into `lang/ar` (the `lang:add` command needs `laravel-lang/publisher`, which is not installed).
- **Tooling**: `laravel/pint` installed from git source registers its own `App\` PSR-4 root; `tests/Pest.php` maps `App\` to `app/` only while tests run, so the architecture rules see this application alone. The formatter ignores the Boost-generated `AGENTS.md` and `boost.json`.
