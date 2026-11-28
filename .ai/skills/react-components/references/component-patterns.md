# Component patterns (React 19 · TypeScript · Tailwind v4 · shadcn/ui)

Contents
- 1. Variants with `cva` + `cn()`
- 2. `ref` as a prop
- 3. Polymorphism without twin components
- 4. Compound components with scoped context
- 5. Typing props
- 6. Controlled and uncontrolled
- 7. Extracting hooks
- 8. shadcn/ui primitives
- 9. Error boundaries for widgets
- 10. Anti-patterns

All examples follow the pack rules: named function components, kebab-case files, tokens only, logical utilities, translated copy, no manual memoization.

## 1. Variants with `cva` + `cn()`

```tsx
// components/callout.tsx
import { cva, type VariantProps } from 'class-variance-authority';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

const calloutVariants = cva('flex gap-3 rounded-lg border p-4 text-sm', {
    variants: {
        tone: {
            info: 'border-border bg-muted text-foreground',
            danger: 'border-destructive/30 bg-destructive/10 text-destructive',
        },
        size: { sm: 'p-3 text-xs', md: 'p-4 text-sm' },
    },
    defaultVariants: { tone: 'info', size: 'md' },
});

type CalloutProps = ComponentProps<'div'> & VariantProps<typeof calloutVariants>;

/** Inline message box for page-level notes. Tones: info, danger. */
export function Callout({ className, tone, size, ...props }: CalloutProps) {
    return <div className={cn(calloutVariants({ tone, size }), className)} {...props} />;
}
```

Rules:
- One `cva` per component, in the component file, with `defaultVariants`. Variant names describe intent (`tone`, `emphasis`, `size`), not colors.
- `cn(variants(…), className)`: caller classes come last so `tailwind-merge` lets them win.
- `ComponentProps<'div'>` includes `ref` in React 19, so `...props` forwards refs without `forwardRef`.
- oxfmt sorts classes inside `cn`, `clsx`, and `cva` (configured in `vite.config.ts`).
- Need a one-off style at a call site? Pass `className`. Need it twice? Add a variant.

## 2. `ref` as a prop (React 19)

```tsx
// components/search-input.tsx (imports omitted: Input from ui, ClearButton, cn)
type SearchInputProps = ComponentProps<'input'> & { onClear: () => void };

export function SearchInput({ onClear, className, ...props }: SearchInputProps) {
    return (
        <div className="relative">
            <Input type="search" className={cn('pe-9', className)} {...props} />
            <ClearButton onClick={onClear} className="absolute inset-e-2 top-1/2 -translate-y-1/2" />
        </div>
    );
}
```

Callers write `<SearchInput ref={inputRef} … />`. When a component must put the ref on an inner element and not the root, destructure it explicitly: `function X({ ref, ...props }: XProps) { return <div><input ref={ref} {...props} /></div>; }`. Never use `forwardRef` (deprecated direction in React 19; import is lint-banned).

## 3. Polymorphism without twin components

A link that looks like a button keeps link semantics and borrows the button's variant classes. This works with both Base UI and Radix primitives and replaces `ButtonLink`, `IconButtonLink`, and similar copies:

```tsx
import { Link } from '@inertiajs/react';

import { buttonVariants } from '@/components/ui/button';
import { show } from '@/routes/invoices';

<Link href={show.url(invoice.id)} className={buttonVariants({ variant: 'outline' })}>
    {t('actions.view')}
</Link>
```

For everything else (a `DialogTrigger` that should render your `Button`, a menu item that is a link), use the primitive library's composition prop: `render={<Button />}` in Base UI (shadcn's default since 2026-07), `asChild` in Radix. Check `components.json` / `components/ui/*` for which library the project uses, and never mix the two. shadcn's Base UI docs warn against `<Button render={<a />}>` for links because Base UI's Button forces `role="button"`.

## 4. Compound components with scoped context

Use for components with regions the caller arranges (shadcn's `Card`, `Dialog`, `Tabs` follow this). Export flat, prefixed names like shadcn does (`StatList`, `StatListItem`): it is tree-shakeable and Fast-Refresh friendly.

```tsx
// features/dashboard/components/stat-list.tsx
import { createContext, use, type ComponentProps } from 'react';

import { cn } from '@/lib/utils';

type StatListContextValue = { density: 'comfortable' | 'compact' };

const StatListContext = createContext<StatListContextValue | null>(null);

function useStatList(): StatListContextValue {
    const context = use(StatListContext);
    if (!context) {
        throw new Error('StatListItem must be rendered inside <StatList>.');
    }
    return context;
}

type StatListProps = ComponentProps<'dl'> & StatListContextValue;

export function StatList({ density, className, ...props }: StatListProps) {
    return (
        <StatListContext value={{ density }}>
            <dl className={cn('grid gap-4 sm:grid-cols-3', className)} {...props} />
        </StatListContext>
    );
}

type StatListItemProps = ComponentProps<'div'> & { label: string; value: string };

export function StatListItem({ label, value, className, ...props }: StatListItemProps) {
    const { density } = useStatList();
    return (
        <div className={cn('rounded-lg border p-4', density === 'compact' && 'p-2', className)} {...props}>
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="text-2xl font-semibold">{value}</dd>
        </div>
    );
}
```

Notes: React 19 renders `<Context value>` directly (no `.Provider`) and reads it with `use(Context)`. The Compiler memoizes the `{ density }` value, so no `useMemo`. `label`/`value` arrive already translated and formatted from the caller.

## 5. Typing props

| Situation | Pattern |
| --- | --- |
| Wraps a DOM element | `ComponentProps<'button'>` (+ `Omit<…, 'children'>` if you control children) |
| Wraps another component | `ComponentProps<typeof Button>` |
| Has variants | `& VariantProps<typeof xVariants>` |
| Conditional props | discriminated union: `{ kind: 'link'; href: string } \| { kind: 'action'; onSelect: () => void }` |
| Children | `children: ReactNode` (only if not already in the element props) |
| Render slot | `renderEmpty?: () => ReactNode` or `empty?: ReactNode` |
| Options derived from data | `as const` array + `(typeof STATUSES)[number]` |
| Page props | `type InvoicesIndexProps = { invoices: InvoiceRow[]; filters: InvoiceFilters }` |

Use `type`, not `interface` (lint-enforced). Don't export a props type unless another module needs it.

## 6. Controlled and uncontrolled

Follow Radix/shadcn naming so components compose: `value` + `onValueChange` (controlled), `defaultValue` (uncontrolled), `open` + `onOpenChange` for overlays. A component either reads `value` from props or owns it via `useState(defaultValue)`; never both at once.

## 7. Extracting hooks

```ts
// features/invoices/hooks/use-invoice-filters.ts
import { router } from '@inertiajs/react';

import { index } from '@/routes/invoices';

import type { InvoiceFilters } from '../types';

export function useInvoiceFilters(filters: InvoiceFilters) {
    function applyFilters(changes: Partial<InvoiceFilters>): void {
        router.get(index.url(), { ...filters, ...changes }, {
            only: ['invoices', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    return { filters, applyFilters, resetFilters: () => applyFilters({ search: '', status: 'all' }) };
}
```

The server echoes `filters` back as a prop, so the URL stays the single source of truth. Debounce text-input-driven calls with the shared `useDebouncedCallback(fn, delayMs)`. If `hooks/use-debounced-callback.ts` is missing, create it once from this snippet (Compiler-safe: refs are touched only in effects and the returned handler); never write a second debounce:

```ts
import { useEffect, useRef } from 'react';

/** Debounces a callback; the timer resets on each call and clears on unmount. */
export function useDebouncedCallback<Args extends unknown[]>(fn: (...args: Args) => void, delayMs: number) {
    const latest = useRef(fn);
    const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
    useEffect(() => { latest.current = fn; });
    useEffect(() => () => clearTimeout(timer.current), []);
    return (...args: Args): void => {
        clearTimeout(timer.current);
        timer.current = setTimeout(() => latest.current(...args), delayMs);
    };
}
```

## 8. shadcn/ui primitives

- Add with the CLI (`npx shadcn@latest add dialog`); the file lands in `components/ui/`. Read it before use: variants and parts are its API.
- Theme changes go through CSS variables in `resources/css/app.css`, not edits to every primitive.
- Project-wide default change (e.g. all buttons get `rounded-full`)? Edit the vendored primitive once, keep the diff small, and say so in the PR. Feature-specific look? A variant on the primitive (if generic) or a shared composite that wraps it.
- Never copy a primitive into a feature to tweak it.
- RTL: `"rtl": true` in `components.json`; directional icons get `rtl:-scale-x-100` (never `rotate-180`, which flips asymmetric glyphs upside down); pass `dir` to portalled content (Popover, Tooltip) per shadcn's RTL notes.

## 9. Error boundaries for widgets

Wrap a widget that can fail on its own (chart, embed, third-party SDK), never a whole page; HTTP errors go to `pages/error.tsx`. `react-error-boundary` needs owner approval:

```tsx
<ErrorBoundary fallbackRender={({ resetErrorBoundary }) => <ErrorState onRetry={resetErrorBoundary} />}>
    <RevenueChart data={revenue} />
</ErrorBoundary>
```

Boundaries do not catch errors from event handlers or async code (promises, timers): handle those where they happen (toast, inline error).

## 10. Anti-patterns

| Don't | Do |
| --- | --- |
| `<div onClick>` | `<button type="button">` or `<Link>` |
| `isPrimary`, `isDanger`, `isSmall` booleans | `variant`, `size` via `cva` |
| `className={'ml-2 ' + (active ? 'text-red-500' : '')}` | `cn('ms-2', active && 'text-destructive')` |
| Defining `function Row()` inside `Table()` | sibling component file or module-level function |
| `React.Children.map` / `cloneElement` to inject props | context or explicit props (`react/no-react-children`, `react/no-clone-element`) |
| `key={index}` on dynamic lists | stable ids (`react/no-array-index-key`) |
| `dangerouslySetInnerHTML` | render structured data; sanitize server-side if unavoidable (`react/no-danger`) |
