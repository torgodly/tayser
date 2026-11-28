# i18n and RTL for Laravel + Inertia + React

Contents
- 1. Decision
- 2. Files and keys
- 3. Server contract
- 4. Frontend wiring
- 5. Using it in components
- 6. Formatting (`lib/format.ts`)
- 7. Fallback if i18next is rejected
- 8. RTL with Tailwind (≥ 4.2)
- 9. shadcn/ui and RTL
- 10. Fonts
- 11. Verification

Stack-agnostic rules: [frontend-architecture i18n-rtl](../../frontend-architecture/references/i18n-rtl.md). This file is the concrete setup; installation is [baseline R3](../../feature-workflow/references/setup-inertia-react.md). The package choice matches the [React catalog](../../package-first/references/catalog-react.md).

## 1. Decision

| Option | Verdict |
| --- | --- |
| **A. `i18next` + `react-i18next`, resources shared as an Inertia once prop, instance created in `withApp`** | **Recommended** (new dependencies → owner approval). Standard `useTranslation`/`t`/`<Trans>` API agents know, CLDR plurals incl. Arabic's six forms, context/gender, typed keys, `i18next-cli` for extraction and missing-key checks. Sync and SSR-safe: no extra request, no hydration mismatch. |
| B. Small in-house hook over Laravel PHP translations | Fallback only if the owner rejects A (sketch in §7). No `<Trans>`, no context, no tooling. |
| C. `laravel-react-i18n`, Laravel↔Inertia bridge packages | Rejected: stale or tiny adoption (see `package-first`). |

Conventions for A: i18next's native syntax (`{{name}}`, `_one`/`_few` plural suffixes, `<0>`/named tags for rich text). Don't emulate Laravel's `:name` or pipe plurals on the frontend.

## 2. Files and keys

```
lang/
├── ar/validation.php, ar/…        server-rendered text (validation, mail, notifications): Laravel
├── en/…
└── frontend/                       UI copy written in JSX: i18next JSON
    ├── ar/common.json, ar/invoices.json
    └── en/common.json, en/invoices.json
```

- One namespace per feature (`invoices`) plus `common` (shared buttons, states). Namespace = feature folder name.
- Keys inside a namespace: `screen.element` in snake_case leaves (`index.empty_title`). Full reference: `invoices:index.empty_title`.
- Text that PHP renders (validation errors, flash messages) arrives already translated in props; never re-translate it on the client.
- Translation files are excluded from the size rule (`engineering-principles`).

Arabic plurals (all six CLDR forms) and rich text:

```json
{
    "index": {
        "count_zero": "لا توجد فواتير",
        "count_one": "فاتورة واحدة",
        "count_two": "فاتورتان",
        "count_few": "{{count}} فواتير",
        "count_many": "{{count}} فاتورة",
        "count_other": "{{count}} فاتورة",
        "terms": "بالمتابعة أنت توافق على <link>الشروط</link>"
    }
}
```

## 3. Server contract

The Laravel pack implements the server side (locale enum, middleware, the translations action, root template): [stack-laravel-i18n](../../backend-architecture/references/stack-laravel-i18n.md). The frontend relies on:

| Shared prop | Value |
| --- | --- |
| `locale` | current locale, e.g. `ar` |
| `dir` | `rtl` or `ltr`, decided by the same locale helper the root template uses for `<html lang dir>` |
| `translations` | `{ common: {...}, invoices: {...} }` from `lang/frontend/{locale}/*.json`, as an **once** prop with key `translations.{locale}` |

Full page loads (including SSR) always receive `translations`; later Inertia visits skip it because the client remembers once props. Switching locale = POST, store the preference, then `Inertia::location(...)`: the browser reloads with the new `lang`/`dir` and a fresh i18n instance.

## 4. Frontend wiring

```ts
// types/global.d.ts — inside sharedPageProps
locale: string;
dir: 'ltr' | 'rtl';
translations: import('i18next').ResourceLanguage;
```

```ts
// lib/i18n.ts
import { createInstance, type ResourceLanguage } from 'i18next';

/** Builds an i18next instance synchronously from the translations the server shared. */
export function createI18n(locale: string, translations: ResourceLanguage) {
    const i18n = createInstance();
    void i18n.init({
        lng: locale,
        resources: { [locale]: translations },
        defaultNS: 'common',
        fallbackLng: false,
        interpolation: { escapeValue: false },
        initAsync: false,
    });
    return i18n;
}
```

```tsx
// app.tsx — Inertia v3 `withApp` runs per render, so SSR gets one instance per request
withApp: (app, { page }) => (
    <I18nextProvider i18n={createI18n(page.props.locale, page.props.translations)}>
        <DirectionProvider dir={page.props.dir}>{app}</DirectionProvider>
    </I18nextProvider>
),
```

- Don't call `i18n.use(initReactI18next)`: it registers a process-global instance, which leaks between requests on the SSR server. The provider is enough.
- `DirectionProvider` comes from the shadcn `direction` component (Radix keyboard navigation follows `dir`).
- Typed keys: generate declarations with `i18next-cli types` (dev dependency, approval) or declare `CustomTypeOptions.resources` from the source-locale JSON, so a wrong key is a type error.

## 5. Using it in components

```tsx
const { t } = useTranslation('invoices');

<Head title={t('index.title')} />
<p>{t('index.count', { count: invoices.length })}</p>
<Trans t={t} i18nKey="index.terms" components={{ link: <Link href={terms.url()} /> }} />
<Button>{t('common:actions.save')}</Button>
```

- Plural selection uses `count`. Numbers shown inside messages come pre-formatted from `lib/format.ts` (`{{amount}}`), so the numbering-system decision lives in one place.
- Shared components receive translated strings as props (`label`, `emptyTitle`) or call `t` from the `common` namespace; they never import feature namespaces.

## 6. Formatting (`lib/format.ts`)

```ts
/** Product decision: one numbering system for all locales ('latn' or 'arab'). */
const NUMBERING_SYSTEM = 'latn';

export function formatNumber(value: number, locale: string, options: Intl.NumberFormatOptions = {}): string {
    return new Intl.NumberFormat(locale, { numberingSystem: NUMBERING_SYSTEM, ...options }).format(value);
}

/** Integer minor units → currency string; fraction digits come from the currency (LYD has 3). */
export function formatMoney(minorUnits: number, currency: string, locale: string): string {
    const formatter = new Intl.NumberFormat(locale, { style: 'currency', currency, numberingSystem: NUMBERING_SYSTEM });
    return formatter.format(minorUnits / 10 ** (formatter.resolvedOptions().maximumFractionDigits ?? 2));
}

export function formatDate(value: string, locale: string, options: Intl.DateTimeFormatOptions = { dateStyle: 'medium' }): string {
    return new Intl.DateTimeFormat(locale, { numberingSystem: NUMBERING_SYSTEM, ...options }).format(new Date(value));
}
```

Add relative time (`Intl.RelativeTimeFormat`) and lists (`Intl.ListFormat`) here when needed, nowhere else. The division is display-only; money math stays in integer minor units on the server. Pass the user's `timeZone` from shared props when it differs from the browser's.

## 7. Fallback if i18next is rejected

`hooks/use-translation.ts` reads `usePage().props.translations` (flattened Laravel PHP groups shared the same way), replaces `:name` placeholders (longest names first), and picks pipe-plural forms by sorting `Intl.PluralRules(locale).resolvedOptions().pluralCategories` into CLDR order (`zero, one, two, few, many, other`), which matches Laravel's pluralizer for `ar` and `en`. Keep the same `t(key, params)` call shape so a later switch to i18next is mechanical.

## 8. RTL with Tailwind (≥ 4.2)

| Physical (lint error) | Logical |
| --- | --- |
| `ml-*` / `mr-*` | `ms-*` / `me-*` |
| `pl-*` / `pr-*` | `ps-*` / `pe-*` |
| `left-*` / `right-*` | `inset-s-*` / `inset-e-*` |
| `start-*` / `end-*` | `inset-s-*` / `inset-e-*` (deprecated since v4.2) |
| `rounded-l-*` / `rounded-r-*` | `rounded-s-*` / `rounded-e-*` |
| `rounded-tl/tr/bl/br-*` | `rounded-ss/se/es/ee-*` |
| `border-l` / `border-r` | `border-s` / `border-e` |
| `text-left` / `text-right` | `text-start` / `text-end` |
| `float-left/right`, `clear-left/right` | `float-start/end`, `clear-start/end` |
| `scroll-ml/mr/pl/pr-*` | `scroll-ms/me/ps/pe-*` |

Also (v4.2+): `mbs-*`, `mbe-*`, `pbs-*`, `pbe-*`, `inset-bs-*`, `inset-be-*`, `border-bs/be`, logical sizes (`inline-*`, `block-*`, `max-inline-*`).

- Flex and grid follow `dir`; never add `flex-row-reverse` for RTL. Prefer `gap-*` over `space-x-*`.
- `rtl:`/`ltr:` only for what logical utilities can't express: transforms (`ltr:-translate-x-full rtl:translate-x-full`), background positions, icons.
- Directional icons: `<ChevronRight className="rtl:-scale-x-100" />` (a mirror, not `rotate-180`, which turns asymmetric glyphs upside down). Never mirror logos, play buttons, clocks, checkmarks.
- Always-LTR values: `<bdi dir="ltr">{iban}</bdi>`; inputs for phone, email, IBAN, card, OTP get `dir="ltr"`, labels follow the page. User-generated text: `<bdi>` or `dir="auto"`.

## 9. shadcn/ui and RTL

- `"rtl": true` in `components.json` before adding components. The CLI writes logical classes but may emit `start-*`/`end-*`; replace them with `inset-s-*`/`inset-e-*` to satisfy the lint rule.
- Existing primitives: `npx shadcn@latest migrate rtl` once; review Calendar, Pagination, and Sidebar by hand.
- Pass `dir` to portalled content (Popover, Tooltip, DropdownMenu) as shadcn's RTL notes require.

## 10. Fonts

Latin-only families (e.g. Instrument Sans, the Laravel starter's default) have no Arabic glyphs. Add the design system's Arabic family to `--font-sans` in `@theme` and to the Vite `fonts` list. No `tracking-*` or `uppercase` on Arabic; give it enough `leading-*`.

## 11. Verification

- `vp check`: `react/jsx-no-literals` (literals in JSX and user-facing attributes) and `frontend/logical-tailwind`.
- `i18next-cli extract --ci` fails when code uses keys missing from the files; `i18next-cli status` reports untranslated keys per locale (if approved).
- Check every new screen in Arabic with `dir="rtl"`, plus the longest locale for truncation. Component tests render shared components in both directions (`react-testing`).
