# Component and Hook Test Recipes

Contents: Custom render helper · Form field with a server error · Typing and submitting ·
Dialog · Loading, empty, error states · Async result · Custom hook · Debounce with fake
timers · Fixed date · Module mock · Right-to-left behaviour

All examples import runner APIs from `vite-plus/test`. Component names are illustrative.
Use the project's custom render helper (`resources/js/test/render.tsx`) instead of
`render` when components need app providers (locale, direction, theme).

## Custom render helper (one per project)

```tsx
// resources/js/test/render.tsx
import { render, type RenderOptions } from '@testing-library/react';
import type { ReactElement, ReactNode } from 'react';

type Options = RenderOptions & { direction?: 'ltr' | 'rtl' };

// Default to the app's default direction ('rtl' for a right-to-left-first product).
export function renderWithProviders(ui: ReactElement, { direction = 'ltr', ...options }: Options = {}) {
    function Providers({ children }: { children: ReactNode }) {
        return <div dir={direction}>{children}</div>;
    }

    return render(ui, { wrapper: Providers, ...options });
}
```

Replace the `<div dir>` with the app's real providers (i18n, direction context) once
they exist. Every test that needs providers uses this one helper.

## Form field with a server error

```tsx
it('marks the field invalid and describes it with the server error', () => {
    render(<TextField label="Email" name="email" error="The email field is required." />);

    const input = screen.getByRole('textbox', { name: 'Email' });
    expect(input).toHaveAttribute('aria-invalid', 'true');
    expect(input).toHaveAccessibleDescription('The email field is required.');
});
```

## Typing and submitting

```tsx
it('submits the trimmed search term', async () => {
    const user = userEvent.setup();
    const onSearch = vi.fn();
    render(<SearchBox onSearch={onSearch} />);

    await user.type(screen.getByRole('searchbox', { name: 'Search orders' }), '  coffee {Enter}');

    expect(onSearch).toHaveBeenCalledWith('coffee');
});
```

## Dialog: open, Escape, focus return

```tsx
it('closes on Escape and returns focus to the trigger', async () => {
    const user = userEvent.setup();
    render(<ConfirmDialog triggerLabel="Delete" title="Delete order?" onConfirm={vi.fn()} />);
    const trigger = screen.getByRole('button', { name: 'Delete' });

    await user.click(trigger);
    await user.keyboard('{Escape}');

    expect(screen.queryByRole('dialog', { name: 'Delete order?' })).not.toBeInTheDocument();
    expect(trigger).toHaveFocus();
});
```

If a primitive needs layout or browser APIs jsdom lacks (measured positions, pointer
capture), cover that behaviour in a browser test instead of stubbing it.

## Loading, empty, error states (one test per state)

```tsx
it('shows the empty message when there are no orders', () => {
    render(<OrderList orders={[]} />);

    expect(screen.getByText('No orders yet')).toBeInTheDocument();
    expect(screen.queryByRole('table')).not.toBeInTheDocument();
});

it('announces loading and disables actions while fetching', () => {
    render(<OrderList orders={[]} isLoading />);

    expect(screen.getByRole('status')).toHaveTextContent('Loading orders');
});
```

## Async result

```tsx
it('shows the confirmation after saving succeeds', async () => {
    const user = userEvent.setup();
    render(<ProfileForm save={vi.fn().mockResolvedValue(undefined)} />);

    await user.click(screen.getByRole('button', { name: 'Save' }));

    expect(await screen.findByText('Profile saved')).toBeInTheDocument();
});
```

## Custom hook

```ts
import { act, renderHook } from '@testing-library/react';
import { expect, it } from 'vite-plus/test';

import { useDisclosure } from '@/hooks/use-disclosure';

it('is open after open() is called', () => {
    const { result } = renderHook(() => useDisclosure());

    act(() => result.current.open());

    expect(result.current.isOpen).toBe(true);
});

it('is closed after close() follows open()', () => {
    const { result } = renderHook(() => useDisclosure());
    act(() => result.current.open());

    act(() => result.current.close());

    expect(result.current.isOpen).toBe(false);
});
```

Test a hook directly only when it has logic of its own or several consumers; otherwise
test it through the component that uses it.

## Debounce with fake timers

```tsx
import { afterEach, beforeEach, expect, it, vi } from 'vite-plus/test';

beforeEach(() => {
    vi.useFakeTimers();
});

afterEach(() => {
    vi.useRealTimers();
});

it('searches once, 300 ms after the user stops typing', async () => {
    const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
    const onSearch = vi.fn();
    render(<SearchBox onSearch={onSearch} debounceMs={300} />);

    await user.type(screen.getByRole('searchbox', { name: 'Search orders' }), 'tea');
    vi.advanceTimersByTime(300);

    expect(onSearch).toHaveBeenCalledOnce();
    expect(onSearch).toHaveBeenCalledWith('tea');
});
```

## Fixed date

```tsx
it('labels orders from today as "Today"', () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-11-08T09:00:00Z'));

    render(<OrderDate value="2026-11-08T07:30:00Z" locale="en" />);

    expect(screen.getByText('Today')).toBeInTheDocument();
    vi.useRealTimers();
});
```

Pass the locale explicitly to formatters in tests; `env: { TZ: 'UTC' }` in the config
pins the time zone.

## Module mock (top level only)

```ts
import { vi } from 'vite-plus/test';

vi.mock('@/lib/analytics', () => ({ track: vi.fn() }));
```

Prefer injecting a callback prop over mocking a module. Mock modules only at a boundary
(analytics, browser APIs, network clients).

## Right-to-left behaviour

```tsx
it('moves to the next tab with ArrowLeft in right-to-left layouts', async () => {
    const user = userEvent.setup();
    renderWithProviders(<Tabs labels={['الطلبات', 'الفواتير']} />, { direction: 'rtl' });

    await user.click(screen.getByRole('tab', { name: 'الطلبات' }));
    await user.keyboard('{ArrowLeft}');

    expect(screen.getByRole('tab', { name: 'الفواتير' })).toHaveAttribute('aria-selected', 'true');
});
```

Add an RTL case only when the component has direction-aware **logic**. Pure styling
(logical CSS properties like `ms-*`/`me-*`) needs no test.
