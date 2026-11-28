# Threat model (money, auth, personal data)

Write one only when the change moves money, touches sign-in, sessions or roles, or handles
personal data. At most 5 lines in the plan. The output is abuse cases, each with one control
and one test; a case without a test goes into your report as a residual risk.

## Format

```markdown
Threat model: Refund order. At stake: merchant balance, customer funds.
1. Other merchant refunds this order → order loaded via actor's merchant scope → test: 404
2. Refund > captured − refunded, or double-click → row lock + idempotency key → test: domain error, one refund
3. Forged provider webhook marks it paid → signature + re-fetch status → test: bad signature 400, no change
Residual: daily refund velocity limit not built yet.
```

## Abuse-case prompts

Pick the ones that match; these are the cases most often missed.

- **IDOR:** an ID changed in the URL or payload reaches another user's or tenant's record.
- **Tampering:** amount, price, fee, rate, role, owner ID, or status sent from the client.
- **Replay and race:** double-submit, two withdrawals at once, a job retried after its side effect.
- **Bad amounts:** negative, zero, fractional minor units, huge, or a switched currency.
- **Enumeration and brute force:** reset forms, phone lookups, OTP or PIN guessing, SMS pumping.
- **Privilege:** a lower role reaching an admin action; staff approving their own request.
- **Forged inbound:** unsigned or replayed webhooks, out-of-order redelivery.
- **Outbound:** SSRF through a callback or logo URL; stored XSS that renders in an admin panel.
- **Partial failure:** a debit without its credit after an exception mid-transfer.

Prefer controls in the domain or database (scoping, locks, constraints) over UI controls.
