# Structure, tokens, types, and naming

## 1. Feature-based folders

Group code by **business domain**, not by technical type. A developer working on billing should find everything in one folder. Labelled example (file extensions from a React pack; same shape in any stack):

```
<frontend root>/
├── pages/ (or screens/, routes/)   route entries only; thin
├── layouts/                         app shell and its parts
├── features/
│   └── <domain>/                    e.g. billing, merchants, transfers
│       ├── components/              domain UI (kebab-case files)
│       ├── hooks/                   domain hooks/composables (use-*.ts)
│       ├── lib/                     pure domain helpers, unit-tested
│       ├── constants.ts             static maps used by 2+ files (per the pack's convention)
│       └── types.ts                 domain view types used by 2+ files (if not generated)
├── components/
│   ├── ui/                          primitives (design system)
│   └── *.tsx                        shared composites
├── hooks/                           shared hooks
├── lib/                             pure shared helpers, formatters, i18n runtime
└── types/                           shared and global types
```

Rules:
- Maximum depth inside a feature: `features/<domain>/<kind>/<file>`. Deeper nesting means the feature should be split into two domains.
- Create a feature folder as soon as a page needs its first subcomponent or hook; do not put helpers next to route files when the framework treats that folder as routes.
- Feature names are plural or domain nouns (`invoices`, `billing`), kebab-case, matching the backend domain where one exists.
- No barrel `index` files that only re-export. Import the module file directly.
- Tests sit next to the code they test, following `testing-strategy`.
- Generated folders (typed routes, API clients) are never edited by hand and are excluded from lint.

## 2. Design tokens

Tokens are the contract between design and code. Define them once in the theme (CSS variables or the framework's theme config) and reference them by role.

| Token group | Examples | Rule |
| --- | --- | --- |
| Color roles | `background`, `foreground`, `primary`, `primary-foreground`, `muted`, `muted-foreground`, `accent`, `border`, `input`, `ring`, `destructive`, `success`, `warning` | Components use roles only. Each role has light and dark values; foreground/background pairs meet contrast rules. |
| Typography | `font-sans` (with Arabic coverage), `font-mono`, type scale | No per-component font sizes outside the scale. |
| Radius | `radius-sm/md/lg` | One radius scale for the whole product. |
| Spacing | the framework's spacing scale | Arbitrary values only with a reason in review. |
| Shadows, z-index layers, motion durations/easings | `shadow-card`, `z-dialog`, `duration-fast` | Name by purpose, not by value. |

- Remove or restrict the framework's default color palette when possible so only design-system colors exist (e.g. Tailwind v4 `--color-*: initial;` inside `@theme`).
- New token → add it to the theme and to `docs/design-system.md` (owned by `design-system-kit` when a design file is the source) in the same change. Never hardcode a hex value "for now".
- Keep the theme file the single place where raw values appear. Lint forbids arbitrary color values elsewhere.

## 3. TypeScript

| Setting / rule | Why |
| --- | --- |
| `strict: true` (never weakened) | null safety and sound inference |
| `noUncheckedIndexedAccess: true` | array/record lookups may be `undefined` |
| `noImplicitOverride`, `noFallthroughCasesInSwitch` | catch silent bugs |
| `verbatimModuleSyntax` or lint `consistent-type-imports` | type-only imports are erased predictably |
| No `any` (use `unknown` + narrowing) | `any` disables checking for everything it touches |
| No non-null `!`; no `as` except `as const` or after a runtime check | casts hide real bugs |
| `type` aliases for props and data shapes (one style project-wide) | consistency |
| Exhaustive `switch` over unions (`never` check or lint rule) | adding a variant forces every branch to update |

Props typing pattern (labelled React example): `type ButtonProps = ComponentProps<'button'> & VariantProps<typeof buttonVariants> & { asChild?: boolean }`. Derive types from a single source (variant maps, generated backend types, `as const` arrays) instead of re-declaring unions by hand.

Server data types: prefer types generated from the backend (models, resources, form requests, shared props). Hand-written types go in the feature's `types.ts` and mirror the backend resource, not the database table.

## 4. Naming conventions

| Thing | Convention | Example |
| --- | --- | --- |
| Files and folders | kebab-case, named after the main export | `invoice-card.tsx`, `use-invoice-filters.ts` |
| Components | PascalCase noun, named export | `InvoiceCard` |
| Page/screen components | PascalCase, framework's export style (e.g. default export for Inertia pages) | `InvoicesIndex` |
| Hooks/composables | `use` + PascalCase, file `use-*.ts` | `useInvoiceFilters` |
| Props types | `<Component>Props` | `InvoiceCardProps` |
| Event props / handlers | `on<Event>` / `handle<Event>` | `onSelect` / `handleSelect` |
| Booleans | `is/has/can/should` prefix (or the primitive library's adjective) | `isOpen`, `hasError` |
| Pure functions | verb phrase | `groupInvoicesByMonth` |
| Constants | `UPPER_SNAKE_CASE` for primitives, camelCase for objects/maps | `MAX_UPLOAD_MB`, `statusVariants` |
| Translation keys | `domain.screen.element`, snake_case leaves | `billing.invoices.empty_title` |
| Test files | `<file>.test.ts(x)` next to the file | `invoice-card.test.tsx` |
| CSS custom properties | `--<group>-<role>` | `--color-primary` |

Never: generic names (`data`, `item2`, `Thing`, `Wrapper2`), unexplained abbreviations (`inv`, `txn`), or files named `utils`, `helpers`, `common`, `misc` that collect unrelated code. A single framework-mandated helper (e.g. shadcn's `cn()` in `lib/utils`) is the only exception and stays single-purpose.
