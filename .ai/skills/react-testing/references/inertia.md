# Testing Inertia (v3) Components

Contents: What needs page context · Prop-driven components · Mocking `usePage` · Form
submission · Navigation · Server validation errors · Leave to other layers

## What needs page context

| API | Reads page context? | In a component test |
| --- | --- | --- |
| `usePage()` | Yes; throws "usePage must be used within the Inertia component" | Mock it (below) or keep the component prop-driven |
| `<Deferred>` | Yes (`usePage`) | Mock `usePage`, or test the fallback and children as separate components |
| `<WhenVisible>` | Yes (`usePage().props`) | Same |
| `<InfiniteScroll>` | Yes (`usePage().scrollProps`) | Prefer a browser test (needs real scrolling) |
| `<Link>` | No. Click calls `router.visit(url, params)` | Spy on `router.visit` |
| `useForm()` | No. Submit calls `router.post/put/patch/get(url, data, options)`, or `router.delete(url, { ...options, data })` | Spy on the router method |
| `<Form>` | No | Spy on the router method; assert rendered errors |
| `router` | Exported from `@inertiajs/react` (re-export of `@inertiajs/core`); one shared instance | `vi.spyOn(router, 'post').mockImplementation(() => {})` |

## Preferred: prop-driven components

```tsx
// Page reads Inertia data once and passes it down.
export default function OrdersIndex({ orders }: { orders: Order[] }) {
    return <OrderTable orders={orders} />;
}
```

`OrderTable` is tested with plain props. The page's props contract is tested on the
server (e.g. Laravel `assertInertia(...)`). No Inertia mocking anywhere.

## When a component must call `usePage()`

Put the mock at the top of the test file (Vitest 5 requires hoisted mocks at top level)
and use a shared helper to build the page object:

```ts
// resources/js/test/inertia.ts
import { usePage } from '@inertiajs/react';
import { vi } from 'vite-plus/test';

export function mockPageProps(props: Record<string, unknown>): void {
    vi.mocked(usePage).mockReturnValue({
        component: 'test',
        props,
        url: '/',
        version: null,
    } as unknown as ReturnType<typeof usePage>);
}
```

```tsx
// resources/js/components/user-menu.test.tsx
import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vite-plus/test';

import { UserMenu } from '@/components/user-menu';
import { mockPageProps } from '@/test/inertia';

vi.mock('@inertiajs/react', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/react')>()),
    usePage: vi.fn(),
}));

describe('UserMenu', () => {
    it('shows the signed-in user name', () => {
        mockPageProps({ auth: { user: { name: 'Huda' } } });

        render(<UserMenu />);

        expect(screen.getByRole('button', { name: 'Huda' })).toBeInTheDocument();
    });
});
```

Type the props with the project's shared page-props type (the
`InertiaConfig.sharedPageProps` augmentation) instead of `Record<string, unknown>`.

## Asserting a form submission without a network

```tsx
import { router } from '@inertiajs/react';
import { store } from '@/routes/orders';

it('posts the chosen quantity to the create-order endpoint', async () => {
    const user = userEvent.setup();
    const post = vi.spyOn(router, 'post').mockImplementation(() => {});
    render(<OrderForm productId={7} />);

    await user.clear(screen.getByRole('spinbutton', { name: 'Quantity' }));
    await user.type(screen.getByRole('spinbutton', { name: 'Quantity' }), '2');
    await user.click(screen.getByRole('button', { name: 'Place order' }));

    expect(post).toHaveBeenCalledWith(
        store.url(),
        expect.objectContaining({ product_id: 7, quantity: 2 }),
        expect.anything(),
    );
});
```

- Import Wayfinder **named route** functions from `@/routes/...` (named imports, as in the
  pack guideline); never default imports from `@/actions`. Comparing with `.url()` keeps
  the test free of hard-coded URLs.
- `restoreMocks: true` in the test config restores the spy after each test.
- What the server does with the request is a server feature-test concern, not this test's.

## Asserting navigation

```tsx
import { show } from '@/routes/orders';

it('navigates to the order when its row link is clicked', async () => {
    const user = userEvent.setup();
    const visit = vi.spyOn(router, 'visit').mockImplementation(() => {});
    render(<OrderRow order={{ id: 12, number: 'A-12' }} />);

    await user.click(screen.getByRole('link', { name: 'A-12' }));

    expect(visit).toHaveBeenCalledWith(expect.stringContaining(show.url(12)), expect.anything());
});
```

Often a plain `toHaveAttribute('href', show.url(12))` on the link is enough and needs no
spy.

## Validation errors from the server

Inertia passes errors to the page as props (`errors`) and `useForm` exposes
`form.errors`. In component tests, render the form component with the `errors` it
would receive and assert the message and `aria-invalid`. Do not simulate the server.

## Leave to other layers

| Concern | Layer |
| --- | --- |
| Which props the page receives, deferred and partial reload props, flash data | Server feature test (Laravel: `assertInertia`, `loadDeferredProps`, `reloadOnly`, `assertInertiaFlash`) |
| Full submit → redirect → flash toast on a critical journey | Browser test (Laravel: Pest browser plugin) |
| Prefetching, polling, infinite scroll, history encryption | Browser test, only if the behaviour is critical |
