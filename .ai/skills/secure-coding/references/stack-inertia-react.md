# secure-coding: Inertia + React stack reference

Client-side APIs for the `secure-coding` steps. Rules stay in the core skill; server-side
mechanics (CSRF middleware, history-encryption config, headers) are in the backend pack's
`stack-*.md` file when one is installed. The client never enforces security: it only avoids
leaking data and avoids creating XSS.

## APIs per step

| Skill section | Client rule and API |
|---|---|
| Authorization | Show or hide UI only from abilities the server shares (recipe in skill `react-components`); never compare role names in components. The server re-checks every request |
| Output | JSX `{value}` escapes. `dangerouslySetInnerHTML` is banned (`react/no-danger`; skill `react-components`, component-patterns reference); render server-sanitized HTML only through one reviewed component. URLs from data: allow-list `https:`/`mailto:`/relative before using them in `href` or `src` (`react/jsx-no-script-url` catches literals only) |
| Page data | Page props, shared props, and deferred props are readable by the user (the initial page object is embedded in the HTML). Never put secrets or other users' data in them |
| Navigation | `Link` and `router` take Wayfinder routes from `@/routes/…`. Never pass a user-supplied URL to `router.visit()`; external redirects are decided and allow-listed on the server |
| CSRF | Inertia's client reads the `XSRF-TOKEN` cookie and sends `X-XSRF-TOKEN` on every request, including `useHttp`. With Laravel, do not add a `csrf-token` meta tag (it stops the token from refreshing). A raw `fetch` call must send the header itself: prefer `useHttp` |
| History | After logout, `router.clearHistory()` (or the server's equivalent) makes encrypted history unreadable; encryption itself is enabled on the server |
| CSP | No inline `<script>` or HTML `on*` attributes (React `onClick` props are fine). Third-party scripts need owner approval and a CSP entry |
| Forms | Never remember or restore secret fields: exclude them from `useForm` remember keys and reset only them on error (skill `react-components`, state-with-inertia reference; skill `react-performance`, optimistic-and-forms reference). `autocomplete="current-password"` / `"new-password"`; allow paste |
| Storage | No tokens or personal data in `localStorage`/`sessionStorage`/IndexedDB. `import.meta.env.VITE_*` values are public |
| Money | Amounts arrive as integer minor units plus currency. No client arithmetic that is sent back; display with `Intl.NumberFormat(locale, { style: 'currency', currency })`. Parse typed amounts as strings (normalize Arabic-Indic digits) and let the server validate. No optimistic UI for money movement |
| Tests | Authorization and escaping are proven by server feature tests; client tests cover masking and that secret fields are not restored (skill `react-testing`) |

## Lint rules (oxlint names)

`react/no-danger`, `react/no-danger-with-children`, `react/jsx-no-script-url`,
`react/jsx-no-target-blank`, `no-eval`, `no-implied-eval`. Disabling any of them follows the
pack guideline's escape-hatch rule (owner approval, with a reason).
