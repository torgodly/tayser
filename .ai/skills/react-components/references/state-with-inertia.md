# State management with Inertia v3

Contents
- 1. Server state = page props
- 2. Mutations and forms
- 3. URL state
- 4. Client-only state
- 5. Abilities in the UI
- 6. When a store (Zustand) is justified
- 7. Anti-patterns → fixes

Inertia makes the server the owner of application data. Most React apps that "need a state library" are re-implementing what page props, partial reloads, and the URL already give you. Apply the `frontend-architecture` decision tree; this file maps each rung to Inertia APIs. Exact API signatures: Boost `inertia-react-development` and `search-docs`.

## 1. Server state = page props

```tsx
// pages/invoices/index.tsx
import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { InvoiceList } from '@/features/invoices/components/invoice-list';
import type { InvoiceFilters, InvoiceRow } from '@/features/invoices/types';

type InvoicesIndexProps = { invoices: InvoiceRow[]; filters: InvoiceFilters };

export default function InvoicesIndex({ invoices, filters }: InvoicesIndexProps) {
    const { t } = useTranslation('invoices');

    return (
        <>
            <Head title={t('index.title')} />
            <InvoiceList invoices={invoices} filters={filters} />
        </>
    );
}
```

- Type every page's props. Shared props (`auth`, `locale`, `translations`, flash) are typed once in `types/global.d.ts` through `InertiaConfig.sharedPageProps` and read with `usePage().props`.
- Pass data down as props. Don't re-fetch what the page already has.
- Refresh with `router.reload({ only: ['invoices'] })` (partial reload) after out-of-band changes.
- Slow or below-the-fold data: **deferred props**, and always render a skeleton while the prop is `undefined`.
- Data that rarely changes and is reused across pages (plans, roles, translations): **once props** (`Inertia::once()`, optionally `->as('key')`).
- Long lists: merge props / infinite scroll; live dashboards: `usePoll` (throttles in background tabs).
- Instant UI on mutation: Inertia **optimistic updates** (automatic rollback), not a parallel local copy.

Never do: `const [rows, setRows] = useState(invoices)` and then edit `rows`. Server data either renders as-is or seeds a form.

## 2. Mutations and forms

| Case | Use |
| --- | --- |
| Standard form | `<Form {...store.form()}>` with render-prop `errors`, `processing` (needs Wayfinder `formVariants: true`) |
| Form needing programmatic control (multi-step, computed fields) | `useForm({...})` + `form.submit(store())` / `form.post(store.url())` |
| Remember unsaved input across back/forward | `useForm('invoices.create', {...})` (remember key); exclude secrets with `dontRemember('password')` |
| Live field validation | Only if the project's ADR chose Precognition (then every form posts to a thin controller + Form Request that calls the action): `useForm(store(), {...})` + `validate('field')` |
| Button-triggered action (archive, approve) | `router.post(archive.url(id), {}, { preserveScroll: true })` or `<Link method="post" as="button">` |
| JSON endpoint that is not a page visit (autocomplete, availability check) | `useHttp` |

Validation stays on the server: the action's `rules()` (or the Form Request when the project uses Precognition). Show `errors.field` next to the field with `aria-invalid` and `aria-describedby`. Disable submit while `processing`.

## 3. URL state

Filters, sort, pagination, active tab, search term, selected record: put them in the query string so reload, back/forward, and shared links work.

```ts
router.get(index.url(), { ...filters, ...changes }, {
    only: ['invoices', 'filters'], // partial reload: only what the filter changes
    preserveState: true,           // keep component state (open menus, focus)
    preserveScroll: true,          // don't jump to top
    replace: true,                 // don't spam history while typing
});
```

- The action validates the query (`rules()`) and echoes the normalised `filters` back as a prop. The component reads filters from props, never from its own copy.
- Debounce text input (~300 ms) with the shared `useDebouncedCallback(fn, delayMs)` from `hooks/use-debounced-callback.ts` (create it once from [component-patterns §7](component-patterns.md) if missing); apply selects/toggles immediately.
- Pagination links from Laravel paginators already carry the query; render them with `<Link preserveScroll>`.

## 4. Client-only state

| Need | API |
| --- | --- |
| One component (open, hover, draft text) | `useState` / `useReducer` |
| Value computable from props/state | plain `const` during render |
| Survives back/forward but not shareable | `useRemember(initial, 'unique-key')` (add the record id to the key for per-record state) |
| Page → persistent layout (title, active nav, sidebar flag) | `setLayoutProps({...})` |
| Deep subtree, low-frequency (compound component internals, widget config) | context created in the feature, provided at the subtree root: `<Ctx value={…}>`, read with `use(Ctx)` |
| App-wide but server-known (current user, permissions, locale) | shared props, not context |
| Device preference needed by SSR (appearance, sidebar collapsed) | cookie read by the server and shared as a prop |

Context rules: one context per concern; keep the provider as low as possible; values that change on every keystroke do not belong in a broad context.

## 5. Abilities in the UI

Hide or disable UI by **abilities**, never by role names. The server computes them from policies; the client only reads booleans. Hiding is UX: every action still authorizes on the server.

```php
// HandleInertiaRequests::share() — sketch (explicit fields, never whole models)
'auth' => [
    'user' => $user?->only('id', 'name', 'email'),
    'can' => $user ? [
        'invoices.create' => $user->can('create', Invoice::class),
        'reports.view' => $user->can('viewAny', Report::class),
    ] : [],
],
```

```tsx
// types/auth.ts: type Abilities = Partial<Record<'invoices.create' | 'reports.view', boolean>>;
const { can } = usePage().props.auth;

{can['invoices.create'] && <Link href={create.url()} className={buttonVariants()}>{t('index.new')}</Link>}
```

- App-wide abilities live in shared `auth.can` (keys `domain.ability`). Per-record abilities ship with the record from the controller (`invoice.can.update`), computed by the same policy.
- Never `user.roles.includes('admin')` in UI code: roles change, abilities stay.

## 6. When a store (Zustand) is justified

Zustand is the default candidate because it is small and hook-based, but it is a new dependency: owner approval through `package-first`. Allowed only when every box in the `frontend-architecture` store checklist is ticked: client-only, not URL-worthy, ≥ 3 distant consumers, frequent updates, must outlive page remounts.

Typical legitimate cases: a media player that keeps playing across visits, an upload queue, a cart drawer opened from many places, a multi-page wizard draft before the server knows about it.

SSR rule: a module-level `create()` store is shared by every request on the SSR server. If the store can hold per-user data, create it per request with `createStore` inside a provider component and read it with `useStore` + a selector; or keep the store strictly client-only state that is identical for everyone at boot.

Never put server data (lists, the current user, permissions) in a store; never mirror page props into it.

## 7. Anti-patterns → fixes

| Anti-pattern | Fix |
| --- | --- |
| `useEffect(() => setTotal(sum(items)), [items])` | `const total = sum(items)` |
| `useEffect` that fetches page data on mount | Return it as a (deferred) prop from the controller |
| Local copy of props edited in place | `useForm(initialFromProps)` and submit |
| Filters in context, lost on reload | URL query + echoed `filters` prop |
| `axios`/`fetch` wrappers for page mutations | `<Form>` / `useForm` / `router.*` (Inertia v3 has its own HTTP client) |
| Flash messages stored in a store | Inertia flash data shared by the server, rendered by a toast component in the layout |
| `localStorage` read during render | read in an effect, or use a cookie the server shares |
