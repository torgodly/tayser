# Secrets, production configuration, dependency vulnerabilities

Contents: [Secrets](#secrets) · [Leaked secret runbook](#leaked-secret-runbook) ·
[Production hardening](#production-hardening) · [Dependency vulnerabilities](#dependency-vulnerabilities) ·
[Checklist](#checklist)

Basics already set elsewhere: env/secret-store only, config layer only, client-prefixed vars
are public ([backend-architecture's errors reference](../../backend-architecture/references/errors-and-configuration.md)).
This file adds lifecycle, privilege, hardening, and advisory triage.

## Secrets

| Rule | Detail |
|---|---|
| Inventory | List every secret in the example env file by name, with a comment: purpose, owner, scope, rotation period. Never a value |
| Separate per environment | Local, staging, and production never share a key, database user, or provider account. Use provider test/sandbox keys outside production |
| Least privilege | Scope each credential to what the app uses: a DB user without DDL rights for the web app, read-only keys for read-only integrations, bucket-scoped storage keys, restricted payment-provider keys |
| Short-lived where possible | Prefer workload identity / IAM roles and expiring tokens over long-lived static keys |
| Rotation | Planned rotation for signing and encryption keys (with a previous-keys list so old data still decrypts, e.g. Laravel `APP_PREVIOUS_KEYS`), immediate rotation on suspicion or staff departure |
| Never in | Repository, fixtures, seeders, tests, docs, logs, error messages, URLs, frontend bundles, CI logs, screenshots, tickets, AI prompts |
| Encrypted env files | If env files are committed encrypted (e.g. `php artisan env:encrypt`), the decryption key lives only in the deploy platform |
| Scanning | Secret scanning + push protection on the repository; a pre-commit scanner is a convenience, CI is the gate |
| Webhook and signing secrets | One per integration and per environment; rotate with an overlap window that accepts old + new |

Agents: when a task needs a secret, reference the env var name and ask the owner to set the
value. Never paste, echo, or print secret values, and never write them to files.

## Leaked secret runbook

1. **Revoke or rotate first**, then clean up. Deleting a commit does not un-leak it: forks,
   caches, and CI logs keep copies.
2. Check provider logs for use of the leaked credential since the leak time.
3. Remove it from history only if the owner decides to (history rewrite affects everyone).
4. Record the incident in the decision log with the cause and the prevention added.

## Production hardening

Check at the first deploy and whenever config changes.

- Debug mode off; generic error pages; no stack traces, SQL, or env dumps in responses.
- Dev-only packages and routes absent: debug bars, devtools endpoints, log viewers, test
  routes, API docs that expose internals (or put them behind admin auth).
- Trusted hosts configured (reset-link poisoning) and trusted proxies listed explicitly,
  never "trust everything" unless the platform guarantees a single trusted hop.
- HTTPS enforced, HSTS on, secure cookies on, session cookie domain as narrow as possible.
- Health endpoints reveal nothing beyond "up".
- File storage: private by default; public disks hold only public assets.
- Database not reachable from the internet; backups encrypted, access-limited, restore-tested.
- Queue dashboards, schedulers, and admin tools behind authentication and authorization.
- CI: least-privilege tokens, actions pinned to commit SHAs, secrets unavailable to
  pull requests from forks.
- Security contact: publish `/.well-known/security.txt` (RFC 9116) when the product is public.

## Dependency vulnerabilities

Audit commands, triage steps (upgrade, mitigate, ignore one advisory ID with an expiry),
and the package-manager config keys are canonical in
Security adds two things to that triage:

- **Reachability:** before choosing between upgrade and mitigation, decide whether the
  vulnerable code path is used (e.g. a Symfony Security firewall bug does not apply to an app
  that does not use that component). Record the reasoning with the advisory ID.
- **Response times:** critical ≤ 2 days, high ≤ 7 days, medium ≤ 30 days, low at the next
  routine update. Production-reachable issues go first.

## Checklist

- [ ] New secrets named in the example env file (no values), scoped, per environment
- [ ] Credentials least-privilege; rotation plan for keys; previous-keys support for encryption keys
- [ ] No secret in code, fixtures, logs, client bundles, or CI output
- [ ] Production: debug off, dev tools absent, trusted hosts/proxies set, storage private
- [ ] Dependency audit green, or each ignored advisory recorded with reasoning and expiry
