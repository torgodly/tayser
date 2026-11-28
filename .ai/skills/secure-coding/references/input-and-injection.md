# Untrusted input and injection

Contents: [Validation at the edge](#validation-at-the-edge) · [Mass assignment](#mass-assignment) ·
[Injection](#injection) · [File uploads](#file-uploads) · [SSRF](#ssrf-server-side-request-forgery) ·
[Open redirects](#open-redirects) · [Checklist](#checklist)

**Untrusted** = anything not produced by your own code in this request: body, query, route
params, headers (including `Host`, `X-Forwarded-*`, `User-Agent`), cookies, uploaded files and
their names, webhook payloads, third-party API responses, imported CSV/XLSX, queued payloads
written by other services, and data stored earlier by users.

## Validation at the edge

| Rule | Why |
|---|---|
| Validate with declarative rules at the entry point; reject invalid input with field errors | One place per endpoint; actions receive typed data (`backend-architecture`) |
| Allow-list formats (enum values, regex anchored `^…$`, ISO codes) instead of block-listing bad characters | Block-lists are always incomplete |
| Bound every string, number, array, and file: max length, min/max value, max items, max size | Unbounded input is a denial-of-service vector (A10, API4) |
| Normalize, then validate: Unicode normalization (NFC/NFKC), trim, convert Arabic-Indic digits (`٠-٩`) to ASCII before numeric checks, lower-case emails | Look-alike and mixed-digit input bypasses checks and duplicates accounts |
| Validate types strictly: `"1e3"`, `"0x10"`, `" 12 "`, arrays where scalars were expected | Loose parsing changes meaning |
| Phone numbers in E.164, currencies in ISO 4217, IBANs with checksum, dates in ISO 8601 | Standard formats have standard validators (`package-first`) |
| Re-validate third-party API responses at the infrastructure client | A compromised or buggy provider is also untrusted (API10) |
| Validation is not authorization and does not prevent races | Pair it with policies and constraints |

## Mass assignment

- Only fields that passed validation reach the model, and only those the role may write
  (`authorization.md` → Property level).
- Keep the framework's mass-assignment guard on. Never disable it globally (e.g. Laravel
  `$guarded = []` or `Model::unguard()` outside seeders).
- Build records from the validated subset, never from "all request input".
- In development and tests, make silently dropped attributes throw (e.g. Laravel
  `Model::preventSilentlyDiscardingAttributes()`), so mistakes surface early.
- Nested payloads (`items[0][price]`) need the same allow-list at every level.

## Injection

| Sink | Safe pattern | Never |
|---|---|---|
| SQL | Query builder / ORM / bound parameters | String concatenation or interpolation with input, even "just for the ORDER BY" |
| SQL identifiers (column, direction, table) | Map user choice → constant from an allow-list (`{"newest": ["created_at","desc"]}`) | Passing `?sort=` straight to an order-by |
| `LIKE` searches | Bind the value and escape `%` and `_` in it | Unbounded wildcards on large tables (DoS) |
| OS commands | Avoid; if unavoidable, a process API with an argument array and a fixed binary | Shell strings with input; `shell=true` |
| Templates | Fixed templates with variables | Building a template from user input (server-side template injection) |
| HTML | Context encoding (`browser-security.md`) | Concatenated markup |
| Headers, emails, logs | Strip CR/LF; use the framework mailer for headers | Raw user values in `Location`, `Set-Cookie`, mail headers, log lines |
| Regular expressions | Fixed patterns; escape user text used inside one; timeouts or linear-time engines | User-supplied patterns (ReDoS) |
| Deserialization | JSON into DTOs with validation | Native object deserialization of untrusted data (PHP `unserialize`, Java/.NET serializers, unsafe YAML tags) |
| XML | Parser with external entities and DTDs disabled | Default parsers on uploads (XXE) |
| Spreadsheet exports | Prefix cells starting with `=`, `+`, `-`, `@`, tab, or CR with `'` | Exporting user text raw to CSV/XLSX (formula injection) |
| NoSQL / search DSL | Typed query builders | Merging request JSON into a query object |

## File uploads

1. **Allow-list types** by inspecting content (magic bytes / detected MIME) *and* the extension.
   Reject everything else. Never trust the client `Content-Type`.
2. **Cap size** at the web server and the app. Cap image dimensions (decompression bombs).
3. **Generate the stored name** (random ID). Keep the original name only as escaped metadata.
4. **Store outside the web root** on a private disk or bucket. Serve through an authorized
   route or a short-lived signed URL, with `Content-Disposition: attachment` and
   `X-Content-Type-Options: nosniff`.
5. **Neutralize active content.** Re-encode images (strips metadata and polyglots, and removes GPS
   location: a privacy gain). Reject SVG and HTML unless sanitized. Never execute or include uploads.
6. **Scan** documents for malware when users share files with other users or staff.
7. **Authorize** both upload (who may attach to this record) and download (object-level check).
8. **Archives:** reject or extract with path-traversal checks (`../`), file-count and total-size limits.

KYC documents (IDs, selfies, bank statements) are restricted data: encrypted storage, staff
access audited, retention period set (`data-protection.md`).

## SSRF (server-side request forgery)

Applies whenever the server fetches a URL that a user influenced: webhooks and callback URLs,
"import from URL", avatars and logos by URL, link previews, PDF renderers loading remote assets.

1. **Prefer an allow-list** of exact hosts. Build the URL yourself (fixed scheme, host, path);
   take only an ID or path segment from the user.
2. If arbitrary hosts are a feature (merchant webhooks): allow `https` only, standard ports only,
   resolve DNS, and reject loopback, private (RFC 1918), link-local, unique-local IPv6, multicast,
   and cloud metadata addresses (`169.254.169.254`, `metadata.google.internal`). Connect to the
   **validated IP** so DNS rebinding cannot swap it.
3. **Disable redirects**, or re-validate every hop.
4. Set short timeouts and a maximum response size. Do not return the raw response or error
   text to the user (blind SSRF probing).
5. Network layer: run outbound fetches from an egress-restricted worker or proxy; require
   IMDSv2 on AWS.

## Open redirects

- Redirect only to named routes, relative paths that start with a single `/` (reject `//` and
  `/\`), or hosts on an allow-list.
- Validate `next`, `return_url`, and `redirect_uri` parameters on input. OAuth redirect URIs
  must match a registered value exactly.
- A redirect to an external site shows an interstitial ("You are leaving…") when user-controlled.

## Checklist

- [ ] Every field typed, bounded, allow-listed; records built only from validated, role-allowed fields
- [ ] No string-built SQL, shell, template, or header; identifiers from allow-lists
- [ ] No native deserialization of untrusted data; XML entities off; CSV cells escaped
- [ ] Uploads: content-checked type, size cap, random name, private storage, authorized download
- [ ] Server-side URL fetches allow-listed, no redirects; redirect targets relative or allow-listed
