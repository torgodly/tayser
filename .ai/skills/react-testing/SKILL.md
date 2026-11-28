---
name: react-testing
description: "Use when writing or reviewing React tests with Vitest, Testing Library, and user-event: interactions, states, keyboard paths, accessible names, hooks, components using Inertia (usePage, useForm, Form, Link, router), mocks and fake timers, frontend coverage, or choosing component vs server vs browser test. Not for backend tests (laravel-pest-testing) or test policy (testing-strategy)."
---

# React Testing (Vitest via Vite+, Testing Library)

Test what the user can perceive and do, never how the component is built. Policy:
[testing-strategy](../testing-strategy/SKILL.md).

**Assumes** Vite+ runs Vitest (`vp test`, imports from `vite-plus/test`), Testing Library,
user-event, jest-dom, and jsdom installed, and the `test` block from [setup](references/setup.md).
Missing → propose it to the owner; meanwhile test at the nearest installed layer (e.g. the server feature
test) and note "component test pending".

## Procedure

1. **Pick the layer** (table below). Don't re-prove in JS what a server test proves; don't fake
   in jsdom what needs a real browser.
2. **Place the file** next to the code (`money-input.tsx` → `money-input.test.tsx`). Shared
   helpers live in `resources/js/test/`. Test files obey the 300-line limit.
3. **Write each test**: `describe('ComponentName')`, one `it()` per behaviour (result +
   condition), `userEvent.setup()` before `render`, query by role and name, `await user.…`,
   jest-dom matchers.
4. **Run** `vp test <file>`, then `vp test`. Coverage is a report-only CI step.

| Behaviour | Test with |
| --- | --- |
| Page props, authorization, validation, redirects | Server feature test (`assertInertia`) |
| Page only composes components with server data | No component test |
| Reusable component: interactions, variants, states, keyboard, accessible name | **Component test** |
| Custom hook with logic | `renderHook` test |
| Pure TS (formatters, money, dates) | Vitest unit test |
| Critical journey across pages; real layout, scrolling, focus | Browser test (Pest browser plugin) |
| Generated Wayfinder helpers | Nothing |

## Writing rules

- Import `describe`, `it`, `expect`, `vi` from `vite-plus/test`, never `vitest`.
- Queries: `getByRole(role, { name })` → `getByLabelText` → `getByText` → … → `getByTestId`
  (last resort: the element probably lacks an accessible name).
- No manual `act()`; `fireEvent` only when user-event can't express it. Async UI: `findBy…` /
  `waitFor`; `queryBy…` only to assert absence.
- Don't test internal state, effects, render counts, memoization, CSS classes, vendored
  `components/ui/*` primitives, third-party behaviour, or large snapshots.

```tsx
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vite-plus/test';

import { QuantityStepper } from '@/components/quantity-stepper';

describe('QuantityStepper', () => {
    it('reports the incremented value when the plus button is pressed', async () => {
        const user = userEvent.setup();
        const onChange = vi.fn();
        render(<QuantityStepper value={1} max={5} onChange={onChange} />);

        await user.click(screen.getByRole('button', { name: 'Increase quantity' }));

        expect(onChange).toHaveBeenCalledWith(2);
    });
});
```

Recipes (forms, dialogs, states, hooks, timers, mocks, RTL): [recipes](references/recipes.md).

## Inertia, accessibility, mocks

- Keep reusable components **prop-driven**: read `usePage()` in pages, layouts, or one typed
  hook. Components that call `usePage()` (or use Deferred, WhenVisible, InfiniteScroll) need a
  top-level `vi.mock` of it.
- Link, `useForm`, and Form don't need page context: spy on `router` (`router.visit`,
  `router.post/put/patch/delete`) and compare with Wayfinder routes (`store.url()`).
  [inertia](references/inertia.md)
- Finding controls by role and name is the first accessibility check. Assert behavioural ARIA
  (`aria-expanded`, `aria-invalid`); custom widgets get a keyboard test. Axe scans belong in browser tests.
- RTL products: render through the custom helper with locale and direction; one `dir="rtl"`
  case only for direction-aware logic.
- Mock only module boundaries. Time: `vi.useFakeTimers()` + user-event `{ advanceTimers:
  vi.advanceTimersByTime }`, real timers restored in `afterEach`. No real network.

Commands: `vp test`, `vp test watch`, `vp test <file>`, `vp test -t "name"`, `vp test --coverage`
(report-only), `vp test -t "…" --repeats=50` for a flake.

## Checklist

- [ ] The behaviour belongs at this layer; no duplicate of a server test.
- [ ] Role + accessible name queries; `getByTestId` only with a reason.
- [ ] `userEvent.setup()`; async UI via `findBy*`/`waitFor`.
- [ ] Each behavioural variant and state has a test; custom widgets have a keyboard test.
- [ ] `vp test` passes; no `.only`/`.skip` committed.
