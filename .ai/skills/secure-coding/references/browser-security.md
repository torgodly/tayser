# Output encoding and browser security

Contents: [Output encoding (XSS)](#output-encoding-xss) · [What the client may receive](#what-the-client-may-receive) ·
[CSRF](#csrf) · [CORS](#cors) · [Security headers](#security-headers) · [CSP rollout](#content-security-policy-rollout) ·
[Checklist](#checklist)

## Output encoding (XSS)

| Context | Safe | Unsafe |
|---|---|---|
| HTML text | The template engine's default escaping (JSX `{value}`, Blade `{{ }}`) | Raw-HTML APIs (`dangerouslySetInnerHTML`, `{!! !!}`, `innerHTML`, `v-html`) with user data |
| HTML attribute | Quoted, escaped attributes set by the framework | Building attribute strings; event-handler attributes from data |
| URL in `href`/`src` | Allow-list schemes (`https:`, `mailto:`, relative); encode components | `javascript:` or `data:` URLs from users |
| JavaScript | Pass data as JSON in a data attribute or as page props | Interpolating values into inline `<script>` |
| CSS | Fixed class names or variant maps | User values in `style` or CSS strings |

- Need rich text (merchant descriptions, notes)? Store Markdown or a restricted format and
  render through an allow-list sanitizer **on the server** before it reaches any raw-HTML API.
- Encode on output, not on input. Store the original; escape for each context where it is shown.
- Admin and staff panels render customer and merchant data: the same rules apply there, and
  a stored XSS there runs with staff privileges.
- Arabic UI: bidi control characters (`U+202E` and friends) in names and filenames can spoof
  how text reads. Strip them from identifiers, or isolate user text (`<bdi>`, `dir="auto"`).

## What the client may receive

- Everything in a response is readable by that user: JSON, page props (e.g. Inertia's page
  object is embedded in the HTML), hidden inputs, source maps, error payloads.
- Send per-role, allow-listed fields through a resource/transformer. Never whole records.
- Shared props sent on every page (current user, permissions, flash) must hold no secrets
  and minimal personal data.
- Client-exposed env vars (e.g. `VITE_*`) are public. Never put secrets there.
- Do not store tokens or personal data in `localStorage`/`sessionStorage`. Clear client
  caches and stores on logout.
- Production builds do not publish source maps publicly unless the owner decides so.

## CSRF

- Every state-changing request authenticated by cookies needs CSRF protection: a synchronizer
  token or double-submit cookie, plus an origin check (`Origin` / `Sec-Fetch-Site`).
  Framework middleware and client wiring: the packs' `references/stack-*.md` files.
- GET, HEAD, and OPTIONS never change state. Prefetchers and link previews call them.
- `SameSite=Lax` cookies help but are not a full CSRF defense on their own.
- Exclude a route from CSRF only when it authenticates differently (e.g. signed webhooks), and
  verify that authentication instead. Never disable CSRF to fix a token-mismatch bug.
- Note: frameworks may skip CSRF checks in unit tests (Laravel does). Do not treat a green
  test suite as proof that CSRF is configured.

## CORS

- Default: no CORS. Same-origin apps (server-rendered or Inertia pages) do not need it.
- When needed, list exact origins. Never reflect the request `Origin` blindly, never allow
  `null`, and never combine `Access-Control-Allow-Origin: *` with credentials.
- Allow only the methods and headers the client uses. CORS is not authorization: the endpoint
  still authenticates and authorizes.

## Security headers

Send on every HTML response (one middleware), and test once that they are present.

| Header | Value |
|---|---|
| `Strict-Transport-Security` | `max-age=63072000; includeSubDomains` (add `preload` only after reading hstspreload.org rules) |
| `Content-Security-Policy` | See rollout below; include `frame-ancestors 'none'` (or `'self'`) |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` (or `no-referrer` for banking pages) |
| `Permissions-Policy` | Disable unused features: `camera=(), microphone=(), geolocation=(), payment=()`; enable only what a feature needs (e.g. `camera=(self)` for KYC selfies) |
| `Cross-Origin-Opener-Policy` | `same-origin` |
| `Cross-Origin-Resource-Policy` | `same-site` |
| `X-Frame-Options` | `DENY` (legacy fallback for `frame-ancestors`) |
| `Cache-Control` on authenticated or sensitive pages | `no-store` |
| Remove | `X-Powered-By`, detailed `Server` |
| Do not send | `X-XSS-Protection` (deprecated; can introduce XSS) |

## Content Security Policy rollout

Target: a strict, nonce-based policy.

```text
Content-Security-Policy:
  script-src 'nonce-{random-per-response}' 'strict-dynamic';
  object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self';
  report-to csp-endpoint
```

1. Generate a fresh random nonce per response; let the framework add it to script and style
   tags it renders (e.g. Laravel `Vite::useCspNonce()`). Never add nonces to every script tag
   by rewriting HTML: that also blesses injected scripts.
2. Remove inline scripts and inline event handlers (`onclick`); attach listeners in code.
3. Ship it as `Content-Security-Policy-Report-Only` first, with a `Reporting-Endpoints`
   header and a rate-limited report endpoint. Fix violations.
4. Enforce it. Keep the report-only header for the next, stricter version.
5. Check it with Google's CSP Evaluator. Re-check when adding third-party scripts, the
   dev server (Vite HMR needs extra sources only in local), or analytics.
6. Third-party scripts need owner approval (A03). Pin them with Subresource Integrity, or
   self-host them. Payment-provider SDKs follow the provider's documented CSP entries.

Other browser APIs: validate `event.origin` on every `postMessage` listener; never send
secrets via `postMessage` to `*`.

## Checklist

- [ ] No raw-HTML sink with user data; rich text sanitized server-side; URL schemes allow-listed
- [ ] Responses and page props carry only allow-listed fields; no secrets in client env vars
- [ ] Cookie-auth writes protected by CSRF token + origin check; GET never mutates
- [ ] CORS absent or exact-origin; never `*` with credentials
- [ ] Security headers and a nonce-based CSP on HTML responses, covered by a test
