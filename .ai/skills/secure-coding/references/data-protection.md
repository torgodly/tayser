# Sensitive data and privacy

Contents: [Classify](#classify-every-field) · [Minimize](#minimize) · [Encrypt](#encrypt) ·
[Display and transfer](#display-and-transfer) · [Retention and deletion](#retention-and-deletion) ·
[Export and access requests](#export-and-access-requests) · [Test data](#test-and-non-production-data) ·
[Checklist](#checklist)

Legal duties depend on where users live and on the regulator (e.g. GDPR for EU residents,
central-bank and AML/KYC rules for financial services). Retention periods and lawful bases are
**owner/legal decisions**: ask, record them as decisions, then implement.

## Classify every field

Classify each new column, prop, log field, and file when you add it.

| Class | Examples | Storage | Logs, analytics, URLs | UI | Non-production |
|---|---|---|---|---|---|
| Public | Product names, public merchant profile | Plain | Allowed | Shown | Allowed |
| Internal | Internal IDs, feature flags, aggregate stats | Plain | Allowed (IDs) | Staff only | Allowed |
| Personal | Name, email, phone, address, device/IP, date of birth | Plain + access control | **Never** (use internal user ID) | Owner + authorized staff | Fake data only |
| Restricted | National ID, passport, KYC documents and selfies, bank account/IBAN, card data, balances and transactions, precise location, biometrics, credentials, tokens, API keys | **Field-level encryption** (credentials: hashed) | **Never** | Masked; full value on demand, audited | Never |

Keep a data inventory in the living docs: field → class → purpose → retention → who can
access. Update it in the same change that adds the field.

## Minimize

- Collect a field only when a current feature needs it. "Might be useful later" is not a purpose.
- Store derived facts instead of raw data when possible (`is_adult` instead of birth date; last 4 digits instead of the full number).
- **Card data:** never let a card number or CVV touch your servers. Use the payment
  provider's hosted fields or tokenization, and store only the token, brand, last 4 digits, and
  expiry. This keeps the app out of most PCI DSS scope. CVV is never stored, even encrypted.
- Do not send personal data to third parties (analytics, error trackers, AI services, CDNs)
  without an owner-approved purpose and a data-processing agreement.

## Encrypt

| Layer | Rule |
|---|---|
| In transit | TLS everywhere, including database, cache, queue, mail, and internal service calls |
| At rest (platform) | Disk, database, and backup encryption enabled by the host. Necessary but not sufficient: it does not protect against an app-level leak or a stolen dump |
| At rest (field level) | Restricted fields encrypted by the app with an authenticated cipher (e.g. AES-256-GCM, or the framework's encrypter: Laravel's `encrypted` cast). Ciphertext columns are `TEXT`-sized |
| Keys | From a secret store, never in the repo; separate keys per environment; rotation supported through a previous-keys list; re-encrypt data in a background job after rotation |
| Lookups on encrypted fields | Encrypted values cannot be searched. For exact match (find a user by national ID), store a **blind index**: a keyed HMAC of the normalized value in a separate column, with its own key |
| Passwords, PINs, recovery codes, reset tokens | Hash, never encrypt (`authentication-and-sessions.md`) |
| Files | KYC documents and statements on a private, encrypted bucket; short-lived signed download URLs; every staff download audited |

Encryption is not access control: an authorized query still returns the decrypted value.
Also hide restricted attributes from default serialization (e.g. Laravel `$hidden`).

## Display and transfer

- Mask by default: `•••• 4821` for accounts and cards, `••• ••• 4567` for phones,
  `a•••@example.com` for emails. Revealing the full value is a separate, authorized, audited action.
- Never put personal or restricted data in URLs, query strings, or route parameters. URLs
  end up in logs, browser history, and `Referer` headers. Use opaque IDs.
- Authenticated pages and personal API responses: `Cache-Control: no-store`.
- Notifications (SMS, push, email subjects) show the minimum: "You received a transfer",
  not the amount and sender's full name, when lock-screen exposure matters.
- Exports and reports: role-checked, rate-limited, generated asynchronously, delivered by
  an expiring link to the requester only, and audited (who, what filter, how many rows).

## Retention and deletion

- Every data class has a retention period, recorded as a decision. Implement it as a scheduled
  pruning job (e.g. Laravel model pruning) with a test.
- Soft delete is not deletion. When the period ends, hard-delete or irreversibly anonymize.
- Financial records often must be kept for a regulatory period even after account closure.
  Keep the transaction rows; separate or pseudonymize the personal data linked to them where
  the law allows.
- Logs, backups, exports, temporary files, and caches also contain data. Give them expiry too.
- Account closure flow: revoke sessions and tokens, stop processing, and schedule deletion or
  anonymization of everything not under legal hold. Audit the closure.

## Export and access requests

When users have a right to access or port their data (e.g. GDPR Art. 15 and 20):

- Authenticated, step-up-protected request; asynchronous job; machine-readable format
  (JSON/CSV); expiring download link; rate-limited (e.g. once per day).
- Include the user's own data only. Exclude other people's personal data (e.g. counterparties'
  details beyond what the user already saw), internal fraud scores, and staff notes, as the law allows.
- Deletion requests follow the closure flow above, with legal-hold exceptions explained to the user.

## Test and non-production data

- Never copy production data into local, CI, staging, or demo environments.
- Factories and seeders use fake data (realistic local names and formats, e.g. Arabic names,
  are fine; real people are not).
- If a production-like dataset is essential, the owner approves it and it is irreversibly
  anonymized before it leaves production (not just masked columns).
- Screenshots, bug reports, and AI prompts follow the same rule: no real personal data.

## Checklist

- [ ] Every new field classified; only needed data collected; card data tokenized by the provider
- [ ] Restricted fields encrypted at the field level; blind index for exact-match lookups
- [ ] Restricted values masked in UI; full reveal authorized and audited; nothing sensitive in URLs
- [ ] Retention period recorded and implemented as a tested pruning job
- [ ] Exports authorized, expiring, audited; no production data outside production
