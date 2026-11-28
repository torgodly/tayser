# Authentication and sessions

Contents: [Build vs buy](#build-vs-buy) · [Passwords](#passwords) · [MFA and step-up](#mfa-and-step-up) ·
[Login, sign-up, recovery](#login-sign-up-recovery) · [OTP codes](#otp-codes) · [Sessions](#sessions) ·
[API and mobile tokens](#api-and-mobile-tokens) · [Checklist](#checklist)

## Build vs buy

- Use the framework's authentication, an official starter kit, or a vetted package
  (`package-first`): e.g. in Laravel, Fortify for 2FA, passkeys, reset, and verification.
- Never write your own password hashing, session handling, token format, JWT library, or crypto.

## Passwords

Normative source: NIST SP 800-63B-4 §3.1.1.2 (final, 2025).

| Rule | Value |
|---|---|
| Minimum length, password is the only factor | 15 characters |
| Minimum length, password is used only with MFA | 8 characters |
| Maximum accepted | at least 64 characters; never truncate silently |
| Composition rules (must contain a digit, symbol…) | none: they are prohibited |
| Breached or common passwords | reject at sign-up and change (blocklist / k-anonymity breach API) |
| Periodic forced change | none; force a change only on evidence of compromise |
| Characters | all printable characters, spaces, and Unicode (Arabic passphrases included) |
| Failed-attempt limiting | required (see Login) |
| Storage | Argon2id (preferred) or bcrypt via the framework hasher; never fast hashes |

Watch the hash input limit: bcrypt uses only the first 72 **bytes**. Arabic letters take two
bytes in UTF-8, so a 40-letter Arabic passphrase is silently truncated.
Prefer Argon2id, or cap the length in bytes and tell the user.

UX: allow paste and password managers, show a strength meter, offer "show password", use
`autocomplete="current-password"` / `"new-password"`.

## MFA and step-up

| Who | Requirement |
|---|---|
| Admin, bank staff, support with customer access | MFA always; phishing-resistant (passkeys/WebAuthn) preferred |
| Merchant owners and anyone who can move money or change payout details | MFA required |
| Customers | MFA offered; required before money movement in fintech |

- Prefer passkeys/WebAuthn, then TOTP apps. SMS OTP is a fallback only (SIM swap, interception).
- Recovery codes: random, single-use, stored hashed, regenerated on use of the last one.
- **Step-up re-authentication** (fresh password, passkey, or OTP within ~5 minutes) before:
  changing email, phone, password, or MFA; adding a payee or payout account; creating API keys;
  high-value or first-time transfers; exporting personal data; any admin impersonation.
- **Transaction signing:** for transfers, bind the OTP or confirmation to the transaction
  details (amount, currency, payee) and show those details on the confirmation screen.
  A code confirmed for one transfer must not authorize another.

## Login, sign-up, recovery

- One generic failure message ("Invalid credentials") with the same status code and similar
  timing whether the account exists, the password is wrong, or the account is locked.
- Throttle by account **and** by IP. An IP-only limit punishes shared networks; an
  account-only limit lets attackers lock out victims. Use an escalating delay or a temporary
  lockout, keep the "reset password" path open while locked, and log every failure.
- Sign-up and "forgot password" never reveal whether an email or phone is registered
  ("If an account exists, we sent a link").
- Reset tokens: CSPRNG ≥ 128 bits, stored hashed, single-use, expire within 60 minutes,
  invalidated when used, when a new one is issued, and on password change.
- Build reset and verification links from the configured application URL, never from the
  request's `Host` header (reset poisoning). Configure trusted hosts.
- After a password reset or change: invalidate all other sessions and tokens, and notify the user.
- Notify the user on sign-in from a new device and on every security-setting change.
- No security questions.

## OTP codes

- ≥ 6 digits, CSPRNG, single-use, expire in ≤ 5 minutes, stored hashed, compared in constant time.
- Max ~5 wrong attempts per code, then require a new code. Count attempts per account, not per session.
- Throttle sends per phone number, per account, and per IP, with a daily cap. Unthrottled
  SMS endpoints are abused for SMS-pumping fraud, which bills you per message.
- Bind the code to its purpose (login vs transfer vs phone change); a login code must not
  confirm a transfer.

## Sessions

| Control | Rule |
|---|---|
| Session ID | Regenerate on login, logout, and privilege change (role switch, impersonation start/end) |
| Cookie flags | `Secure`, `HttpOnly`, `SameSite=Lax` (or `Strict` for admin apps); `__Host-` prefix when no subdomain sharing is needed |
| Idle timeout | Short for money and admin apps (e.g. 15 minutes for banking/admin, 30 for customers) |
| Absolute timeout | e.g. 8–12 hours; re-authenticate after it |
| Logout | Invalidates the session server-side; also offer "sign out all devices" |
| Storage | Server-side session store; encrypt session payloads that hold anything sensitive |
| Concurrency | Show active sessions/devices; admins may limit concurrent sessions |
| Impersonation | Requires a permission + step-up, is time-boxed, visibly bannered, audited start to end, and can never impersonate a higher role |

## API and mobile tokens

- Short-lived access tokens with explicit scopes/abilities; refresh tokens rotate on every use,
  and reuse of an old refresh token revokes the whole family.
- Store tokens hashed server-side; show a personal API key once at creation.
- Browser apps: keep session tokens in `HttpOnly` cookies, not `localStorage` (XSS can read it).
- Never put tokens in URLs or query strings (they end up in logs and `Referer` headers).
- If using JWTs: allow-list the algorithm (reject `none`), verify signature, `exp`, `iss`, `aud`;
  keep them short-lived because they cannot be revoked individually without a deny-list.
- Revoke tokens on password change, MFA reset, role removal, and account closure.

## Checklist

- [ ] Framework or vetted auth; NIST 800-63B-4 passwords with a breached check; Argon2id or byte-capped bcrypt
- [ ] MFA required for staff and money movers; step-up before sensitive changes; transfers signed
- [ ] Generic errors; throttling per account + IP; no enumeration in sign-up or reset
- [ ] Reset/OTP tokens random, hashed, single-use, short-lived, purpose-bound; sends throttled
- [ ] Session rotated on login; secure cookies; timeouts; logout and password change revoke sessions server-side
