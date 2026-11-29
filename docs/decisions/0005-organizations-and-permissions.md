# ADR 0005: Organizations, permissions, sign-in and governance mechanics

Status: accepted, 2026-11-28 (Phase 0, revised after the Phase 0 QA gate). Extends ADR 0001 and ADR 0003 where they are silent.

## 1. Organizations and permission teams

- **Registry with a shared key.** `organizations` (id, type) is a registry. `tayser_organizations`, `banks` and `merchants` use the registry row's id as their own primary key (`foreignId('id')->primary()->constrained('organizations')`), created by the `IsOrganization` model concern. Organization ids are therefore unique across types.
- **Team = organization id.** spatie/laravel-permission runs in teams mode with `team_id` = that id. The package's permission tables stay as published. `users.organization_id` (the ADR 0001 morph) also references `organizations`, so the morph has a real foreign key.
- **Roles are global templates** (`team_id` null) named `{portal}.{role}` (`merchant.owner`, `bank.manager`, `tayser.general_manager`). Assignments carry the user's organization as team, and a role cannot be assigned outside its portal.
- **Reads are scoped by the user, not by a global.** `HasOrganizationRoles` overrides `roles()`/`permissions()`: a loaded user filters by its own organization. Eager loading, which builds the relation on a blank model, relies on the invariant that assignments are only written through `assignStaffRole()`. An arch test (`RoleAssignmentArchTest`) forbids `assignRole`, `syncRoles`, `givePermissionTo` and their siblings anywhere else.
- **Permission catalogue** = backed enums per portal, values prefixed by portal. `SyncPermissionCatalogue` (idempotent, run by `PermissionCatalogueSeeder` in every environment) gives each role exactly its enum list. Code checks permissions, never role names. Tayser has no customer or limit decision permission (ADR 0003 §6), and merchants have no reveal permission.
- **Role sets** follow the specs' §1 tables, with these choices where the specs are open:
    - Merchant finance is owner-only (plan §8).
    - The bank **manager** holds every bank permission except the system administrator's (limit-policy approval and integration). The bank spec gives the manager whole-branch authority, and it must hold every officer permission to invite officers under the subset rule (§2). Maker-checker still applies per request: requester ≠ approver.
    - The bank `system_admin` approves limit policy and manages integration.
- **Administrators** are role-based: merchant owner, bank manager and Tayser general manager. They receive security notifications, and the last active one of an organization can never be suspended. `users.manage` only decides who may invite and suspend.
- **Invitations** follow a per-role matrix (`StaffRole::invitableRoles()`):
    - owner → branch manager or seller;
    - branch manager → seller;
    - bank manager → activation or collection officer;
    - general manager → operations, finance, risk, support or content.

    The invited role's permissions must also be a subset of the inviter's. So nobody can invite their own role (no one can create their own checker), and the bank system administrator, who lacks the officers' permissions, invites nobody.

## 2. Sign-in (Fortify as the engine)

- Fortify provides the sign-in pipeline (`authenticateThrough`), `AuthenticatedSessionController` and the `LoginResponse`/`LogoutResponse` contracts. `Fortify::ignoreRoutes()` and no Fortify feature is enabled: Tayser registers one route set per portal (`routes/portals/auth.php`) and runs its own phone flows.
- **HTTP-mode exception.** Signing in, regenerating sessions and holding pending steps in the session need the guard and session, which actions may not touch (arch rule). These endpoints are thin controllers in `App\Http\Controllers\Auth` with Form Requests; every rule lives in an action. All other routes stay action routes (mode a).
- **Lockout.** Five failed proofs of identity lock the account for 15 minutes (`RecordSignInFailure`). A failed proof is a wrong password, or a wrong, expired or used-up sign-in or reset code. The lock is audited, the user gets an SMS and the administrators are notified. Unknown numbers get the same messages, a cached mirror of the lockout and the same bcrypt cost. That cost comes from a dummy hash made once with `Hash::make`, so it follows `BCRYPT_ROUNDS`; invited users without a password use it too. Every per-number counter and rate limit is keyed on the E.164 number (`LibyanPhone::key`), so reformatting a number neither dodges a limit nor tells numbers apart.
- **Lockout denial of service: trusted browsers are exempt (decision for M5).** A sign-in from a trusted browser ignores the account lock. Anyone can lock any account by guessing passwords, and locking the general manager during an emergency must not work. A trusted browser has already passed an SMS code for that user and carries an unguessable token.
    - Wrong passwords on a trusted browser count on the browser. The 5th revokes its trust, and that attempt and every later one count against the account like any unknown browser.
    - The per-number and per-IP login rate limits still apply.
    - Rejected alternative: a per-account-and-IP lock. It is weak against attackers with many IPs and against office NAT, where a whole bank branch shares one IP.
- **New device = mandatory second factor.** A trusted browser holds a random 64-character token in an encrypted, http-only cookie; only its SHA-256 is stored.
    - Trust lasts **90 days** (`trusted_devices.expires_at`; the cookie lives as long).
    - Trust is revoked on password reset, on suspension and after 5 wrong passwords on that browser.
    - Any other browser gets a 6-digit SMS code: valid 5 minutes, 3 attempts, resend after 45 s. A new sign-in code replaces the previous one, and re-submitting the password within 45 s reuses it.
    - After the code, the account is re-checked: active and not locked.
- **SMS quota.** At most 10 codes per number per day, all purposes together (`SmsQuota`). Numbers without an account spend the same quota.
- **Remember me** does not create a persistent authentication cookie, which would defeat the 15/30-minute idle timeouts. The design's checkbox will remember the phone number (UI only, Phase 3).
- **Idle timeout.**
    - Enforcement is server-side per portal (`portal.idle`). The session ends, the URL is kept as intended, and the user returns to it after signing in again, but only inside the same portal.
    - While the user is active, the client posts a keep-alive at most once a minute (`POST /{portal}/session/keep-alive`), so typing a long form is never signed out on submit.
    - After the timeout without activity, the client reloads.
    - Drafts keep only allow-listed, non-restricted fields in sessionStorage.
- **Sessions end on a password change for any session driver.** `AuthenticateSession` (`auth.session`) runs on every portal route. Deleting the database session rows remains as a second layer.
- **Password reset by phone**: phone → code → new password within 10 minutes of the code.
    - The form reuses a code that is still open: no new text, nothing voided. The resend button sends a new code after 45 s without voiding older reset codes, so a third party cannot void a victim's code. Each session verifies only its own code.
    - Numbers without an account follow the same resend clock and quota through a cached stand-in, so `resend_in` is identical.
    - A reset unlocks the account, ends every session, forgets every trusted browser and notifies the administrators.
- **Passwords**: ~~12–64~~ 6–64 (amended) characters, no composition rules, breached passwords refused in production. The `secure-coding` 15-character floor applies without MFA; the new-device code is the second factor.
    - **Amendment (2026-11-29, owner decision D9, docs/plan.md).** Staff passwords are **6–64 characters**, still with no composition rules and breached passwords refused in production. The owner accepted the shorter floor because a new browser always needs the SMS code (the second factor) and five failures lock the account. `Password::defaults()` carries the rule; every password checklist in the UI says «6 أحرف على الأقل». The invitation (MW-0.3) takes one password field with a show/hide toggle, as drawn, so `AcceptInvitation` no longer asks for a confirmation; the reset (MW-0.2) keeps its confirmation, as drawn there.
    - **Locked accounts can reset (2026-11-29).** A locked user may verify a **reset** code (sign-in codes stay refused while locked); wrong reset codes still count towards the lockout, and each reset code allows 3 attempts. The successful reset clears the lock (already the case) and its `password_reset` audit entry records `unlocked: true`. The lock screen's «أو غيّر كلمة المرور الآن» therefore works.
- **Invitations**: 7-day single-use links (ADR 0003 wins over the specs' 48 h). Acceptance requires the user to still be `invited`. Suspension retires the user's open invitations.
- **CSP.** The security-headers middleware sends a nonce-based `Content-Security-Policy-Report-Only` (tested). It **switches to an enforcing `Content-Security-Policy` before production**, after the Figma UI lands and a report endpoint has shown no violations.

## 3. Governance

- `ApprovalRequest` adds `current_values` and an **approver organization** to the ADR 0003 fields. A partial unique index allows one pending request per organization, type and subject. Requests expire after 7 days (`governance:expire-approvals`, hourly, idempotent).
- **Handlers** (`App\Support\Governance\ApprovalHandler`) are adapters per type:
    - `payloadFrom()` builds the typed payload;
    - `authorize(ApprovalAbility, actor, ?subject, payload)` decides who may propose and who may decide, so it can depend on the subject and on amounts in the payload;
    - `approverOrganization()` names the deciding organization, which may differ from the requester's and the subject's (e.g. a merchant's change decided by Tayser);
    - `currentValues()` and `validate()` receive the subject;
    - `apply()` calls the action that makes the change, inside the decision's transaction.

    The policy adds what holds for every type: active actor, deciders in the approver organization, requester ≠ approver, only the requester withdraws, and a 404 outside the actor's organizations. Phase 0 ships the cash switch and the dunning durations; tests drive a fake subject-bound, cross-organization, amount-dependent handler.

- The emergency cash stop cancels pending cash-switch proposals and audits each one.
- **Audit.**
    - The log uses spatie/laravel-activitylog, log name `audit`, configured with the `AuditEntry` model.
    - `activity_log` has an `organization_id` foreign key indexed with `created_at`, `timestampsTz` and jsonb on PostgreSQL. The package migration was adapted in place because no data existed yet.
    - The log is **append-only** at every layer: model events, an append-only builder, and database triggers that reject UPDATE and DELETE (PostgreSQL, and SQLite so the suite proves it).
    - **Retention is forever**: `clean_after_days` is null, and `activitylog:clean` is wired to an action that refuses.
    - IP address and user agent are added in one place (`AppServiceProvider::configureAudit`, fed through hidden Laravel Context).
- **Sensitive reveal.**
    - A `SensitiveReveal` row per user, record and field, lasting 5 minutes; the reason must be at least 10 characters.
    - Subjects implement `HasSensitiveFields::allowsSensitiveRevealTo()`, which the Customer will implement in Phase 1 (its own bank and Tayser, never merchants), on top of the portal's reveal permission.
    - `LoadActiveReveals` loads a page's windows in one query, and `ActiveReveals::present()` masks or reveals each value.
- **Migrations edited in place.** The approver-organization columns, the trusted-device expiry and failure columns, and the audit-table changes were edited into their original Phase 0 migrations. No environment holds data yet; from Phase 1 on, migrations are immutable.

## 4. Other choices

- **Money.** `Lyd` and `Rate` use exact fractions, so p/2 never rounds.
    - Limit portions (e.g. 33% of a salary) round **down** to the dirham.
    - `installments()` refuses non-positive totals, totals off the 2-decimal grid, and totals too small to split.
    - `Lyd::of()` accepts commas only as thousands separators.
- **SMS**: `SmsGateway`. The `log` driver writes to `storage/logs/sms.log` and refuses to run in production; tests use the in-memory `array` driver.
- **Rate limits** (all tested): `web` 300/min; `login` 10/min per number+IP and 30/min per IP; `otp-verify` 10/min per session+IP and 30/min per IP; `otp-send` 3/min per session and IP, 20/min per IP (offices and carrier NAT share one address; amended 2026-11-29), 10/h per session, 10/h per number. A throttled Inertia request comes back to the page with a translated inline error naming the wait (`throttle` error key), never the framework's 429 page; `invitations` 10/min; `keep-alive` 4/min; `governance` 20/min.
- **Not done on purpose:**
    - (N4) No `public_id` on `organizations` and `activity_log`: they never leave the server. Organizations are exposed through their concrete rows, which have one; audit views will use a resource keyed on the entry's id, scoped by organization.
    - (N5) No composite foreign key (type, id) on morphs. The registry's globally unique id already makes `organization_id` a real foreign key, and PostgreSQL cannot enforce a type match without a redundant type column on the registry key.
- **Morph aliases**: organization, merchant, bank, tayser, branch, user, invitation, trusted_device, otp_challenge, approval_request, sensitive_reveal, audit_entry.
- **Merchant status** is a backed enum until Phase 1 adds its state machine on the same column.
- **Arabic framework strings** are generated from `laravel-lang/lang` data into `lang/ar`; `lang:add` needs `laravel-lang/publisher`, which is not installed.
- **Tests** get the permission catalogue once with the migrations (`#[Seeder]` on `TestCase`), not per test. The suite runs serially in about 9 s, or with `--parallel`.
- **Tooling**: the formatter ignores the Boost-generated `AGENTS.md` and `boost.json`.
