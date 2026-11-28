# React Compiler: what it changes for authors

Canonical owner of the kit's memoization policy (other skills link here). The Compiler memoizes components, hooks, JSX, values, and callbacks at build time; correct output depends on the [Rules of React](https://react.dev/reference/rules). Check it is enabled: `command grep -n reactCompilerPreset vite.config.ts` (or `babel-plugin-react-compiler` in the build config).

## 1. Memoization policy

- **New code: no `useMemo`, `useCallback`, `memo`, or `forwardRef`.** Their import from `react` is banned by `no-restricted-imports`. react.dev: rely on the compiler "and using `useMemo`/`useCallback` where needed to achieve precise control"; `forwardRef` is unnecessary in React 19 (ref is a prop).
- **Pre-approved escape hatch** (no owner approval needed) for precise control only:
  - a value used as an effect dependency that must keep its identity so the effect does not re-run;
  - a value or callback passed to a library hook the Compiler does not compile;
  - code inside a component the Compiler skips (`react/incompatible-library` reported it).

  Write the disable on the import line with a reason:
  ```ts
  // oxlint-disable-next-line no-restricted-imports -- stable effect dependency: socket options
  import { useMemo } from 'react';
  ```
  Try restructuring first: move the value inside the effect, or use `useEffectEvent`. `reportUnusedDisableDirectives` flags hatches that are no longer needed.
- **Legacy code you move or refactor:** drop the manual memo only if the component still compiles (DevTools "Memo ✨" badge, no compiler diagnostics) and its tests stay green. Otherwise keep it, behind the documented hatch.
- No hand-made caches (`useRef` memo, module-level maps) to "optimize": they hide data flow from the Compiler.
- Context values (`<Ctx value={{ a, b }}>`) are memoized by the Compiler: no `useMemo` around them.

## 2. Rules of React → lint rule → what to do

| Rule | Lint rule (oxlint, compiler-powered) | Do instead |
| --- | --- | --- |
| Render is pure: no `Date.now()`, `Math.random()`, `crypto.randomUUID()` during render | `react/purity` | compute in handlers/effects, take it from props, `useId` for ids |
| Don't read or write `ref.current` during render | `react/refs` | refs in effects and handlers only |
| Don't mutate props, state, or values passed to JSX | `react/immutability` | new objects/arrays (`[...items, next]`, `toSorted()`) |
| Don't assign globals or module variables during render | `react/globals` | `useState`/`useRef`, or outside React |
| Don't define components inside components | `react/static-components` | sibling component or module-level function |
| No `setState` during render | `react/set-state-in-render` | derive the value; `key` the component to reset state |
| No synchronous `setState` in an effect body | `react/set-state-in-effect` | derive during render; handle user changes in handlers |
| Don't derive state in effects | `react/no-deriving-state-in-effects` | `const derived = f(props)` |
| Hooks only at the top level | `react/rules-of-hooks` | move conditions inside the hook's logic |
| Effect dependencies complete | `react/exhaustive-deps` | include them, or move non-reactive logic to `useEffectEvent` |
| `useMemo` callback returns a value | `react/use-memo`, `react/void-use-memo` | — |
| Manual memo must be preservable | `react/preserve-manual-memoization` | fix deps or drop the memo (legacy rule above) |
| Libraries with interior mutability | `react/incompatible-library` | isolate the usage in a small leaf component |
| Child errors are caught by boundaries, not try/catch around JSX | `react/error-boundaries` | an error boundary (see SKILL "Errors") |
| Syntax the Compiler can't handle | `react/unsupported-syntax` | rewrite (no `eval`, `with`) |
| No suppression of React rules | `react/rule-suppression` | fix the code: a suppression makes the Compiler skip the whole function |

`categories.correctness = "error"` with the `react` plugin turns on the correctness-category rules; `rules-of-hooks`, `exhaustive-deps`, `rule-suppression`, `unsupported-syntax`, and `no-deriving-state-in-effects` are listed explicitly in the [baseline lint block](../../feature-workflow/references/setup-inertia-react.md).

## 3. Effects under the Compiler

Effects synchronise with systems outside React (DOM APIs, subscriptions, timers). Before writing one, check react.dev's "You Might Not Need an Effect":

| Instead of an effect that… | Do |
| --- | --- |
| computes a value from props/state | compute during render |
| resets state when a prop changes | `key={id}` on the component |
| reacts to a user action | handle it in the event handler |
| fetches page data | controller prop or deferred prop |
| reads the latest prop inside a long-lived subscription | `useEffectEvent(() => …)` (React 19.2); never list it in deps; never use it to silence the linter |

## 4. Opting out (rare)

- `"use no memo"` as a function's first statement makes the Compiler skip it. react.dev calls it "a temporary debugging tool, not a permanent solution". Use it locally to bisect a Compiler bug; committing it needs owner approval and an issue link.
- An incompatible third-party hook: wrap its usage in a small leaf component so only that component loses optimization.

## 5. Verifying

- React DevTools marks compiled components with "Memo ✨". A missing badge usually means a Rules-of-React violation or a suppression.
- `vp check` runs the compiler-powered rules; treat each as a bug, not a style nit.
- Profiling and render counts: `react-performance`.
