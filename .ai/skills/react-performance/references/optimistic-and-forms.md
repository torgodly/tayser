# Optimistic updates, forms, search (React + Inertia v3)

Contents: [Optimistic updates](#optimistic-updates) · [Forms](#forms) ·
[Search as you type](#search-as-you-type-server-filtered)

Decide **whether** to be optimistic with the [decision table](../../performance-ux/references/perceived-performance.md#optimistic-ui-decision-table).
This file covers **how**.

## Optimistic updates

Inertia snapshots only the props your callback changes. It reverts them on failure (on a 422 it
keeps the validation errors), restores the previous optimistic state when a visit is interrupted,
and doesn't let a server response overwrite a prop until the **last** optimistic request touching
that prop resolves.

```tsx
// 1. router: chain before the visit
router
    .optimistic<{ post: Post }>((props) => ({
        post: { ...props.post, liked: true, likes: props.post.likes + 1 },   // shallow merge → spread nested
    }))
    .post(likes.store(post.id).url, {}, {
        preserveScroll: true,
        onError: () => toast.error(t('like_failed')),   // rollback is automatic; telling the user is not
    });

// 2. <Form>: the callback also receives the form data
<Form
    action={todos.store()}
    optimistic={(props, data) => ({
        todos: [...props.todos, { id: `temp-${crypto.randomUUID()}`, name: data.name, done: false }],
    })}
    resetOnSuccess
>
    {/* … */}
</Form>

// 3. useForm: call optimistic(), then submit
const form = useForm({ title: '' });
form.optimistic((props) => ({ posts: [...props.posts, { title: form.data.title }] }));
form.post(posts.store().url);
```

Rules:
- Return a **partial** object and spread nested objects. Temporary IDs are replaced by the server response.
- Show pending items as visually pending (e.g. reduced opacity) when the server may still reject them.
- Disable conflicting actions on the same item while it is pending (e.g. "delete" on a temp item).
- With `useHttp`, the callback receives and updates the **form data**, not page props.
- NEVER be optimistic for payments, transfers, balances, irreversible deletes, or permission changes.

## Forms

```tsx
<Form
    action={orders.update(order.id)}
    disableWhileProcessing                 // sets `inert` on <form> while processing
    setDefaultsOnSuccess                   // edit form: new values become the baseline (isDirty resets)
    invalidateCacheTags={['orders']}       // flush prefetched pages showing orders
    options={{ preserveScroll: true }}
    className="inert:opacity-60"
>
    {({ errors, processing, recentlySuccessful, validate, invalid, validating }) => (
        <>
            <TextField name="reference" error={errors.reference} onBlur={() => validate('reference')} />
            <SubmitButton busy={processing} label={t('save')} busyLabel={t('saving')} />
            {recentlySuccessful && <InlineSuccess>{t('saved')}</InlineSuccess>}
        </>
    )}
</Form>
```

| Need | Inertia feature |
|---|---|
| Prevent double submit | `disableWhileProcessing`, or `disabled={processing}` on the button |
| Progress label | `processing` (slot prop or `useForm`) |
| Upload progress | `progress?.percentage` (slot prop or `useForm`) in a `<progress>` |
| Inline server validation | **Only if the project's ADR chose Precognition.** Otherwise, check formats on the client and validate on submit. With Precognition: `validate(field)`, `touch(field)` + `validate()`, `invalid(field)`, `validating`. The first request goes out immediately, then requests debounce to 1500 ms by default (`validationTimeout`). |
| Keep input on error | Default (`preserveState: true` for non-GET). Never `resetOnError` except for secret fields: `resetOnError={['password']}`. |
| Reset after create | `resetOnSuccess` (create forms only) |
| Success flash | `recentlySuccessful` (2 s by default) or a server flash message |
| Don't re-fetch lazy props on a validation redirect | `options={{ except: ['comments'] }}` |
| Cancel when leaving | `cancelOnUnmount` |
| Remember an unsent draft across navigation | `useForm('CreateOrder', {...})` (remember key) or `useRemember` |

Focus the first invalid field after a failed submit (`onError` → `document.querySelector('[aria-invalid="true"]')?.focus()`),
or let the shared form-field components do it ([accessibility](../../frontend-architecture/references/accessibility.md)).

## Search as you type (server-filtered)

```tsx
// features/orders/hooks/use-order-search.ts
export function useOrderSearch(initialQuery: string) {
    const [query, setQuery] = useState(initialQuery);
    const [isSearching, setIsSearching] = useState(false);

    const search = useDebouncedCallback((nextQuery: string) => {
        router.get(
            orders.index().url,
            { q: nextQuery || undefined },
            {
                only: ['orders'],            // partial reload: don't recompute other props
                reset: ['orders'],           // replace, don't merge, when using merge/scroll props
                preserveState: true,         // keep input focus and local state
                preserveScroll: true,
                replace: true,               // no history entry per keystroke
                onStart: () => setIsSearching(true),
                onFinish: () => setIsSearching(false),
            },
        );
    }, 300);

    function updateQuery(nextQuery: string) {
        setQuery(nextQuery);                 // input updates immediately
        search(nextQuery);                   // network is debounced
    }

    return { query, updateQuery, isSearching };
}
```

- `useDebouncedCallback` is the shared hook in `hooks/use-debounced-callback.ts`; if missing, create it once from
  [component-patterns §7](../../react-components/references/component-patterns.md). Don't write a new debounce per feature.
- A new **sync** visit cancels the in-flight one, so stale responses never land.
- Keep the old results visible and dim them while `isSearching` is true. Show distinct
  "no results" and error states.
- For a pure client-side filter over an already loaded, bounded list, skip the network and
  `useDeferredValue(query)` instead (see [rendering-and-compiler.md](rendering-and-compiler.md#usedeferredvalue-a-fast-input-drives-a-slow-render)).
- Autocomplete or lookup that isn't page data: use `useHttp` (`get(url)`) against a JSON route
  instead of a page visit.
