# ADR 0004: Frontend baseline

Status: accepted, 2026-11-28.

1. **Primitives:** shadcn with the **Base UI** base (`@base-ui/react`, base-nova style) and RTL enabled. The two bases are never mixed.
2. **Icons:** **Hugeicons Stroke Rounded** (`@hugeicons/react` + `@hugeicons/core-free-icons`), the design's set. lucide-react is removed once the kit is migrated. Directional icons mirror in RTL.
3. **Font:** the design uses Thmanyah Sans, but no files or license are available (owner decision D3). The stand-in is **IBM Plex Sans Arabic**, self-hosted through `laravel-vite-plugin/fonts` `fontsource()`, with weights 400, 500 and 700. Figma's 900 maps to 700. Swapping the font later is a token change only.
4. **Tokens:** the Figma variables (light and dark) are mapped into `resources/css/app.css` `@theme`, and the mapping is documented in `docs/design-system.md`. Hex values never appear in components.
5. **i18n:** Arabic is the default and English is complete. RTL comes from the locale and only logical utilities are used. Numbers use Latin digits. Money is shown as `4,500.00 د.ل`. Dates follow `22 أكتوبر 2026` or `22/10/2026`, in the Africa/Tripoli time zone.
6. **Tables:** plain tables for fixed server-paginated lists. `@tanstack/react-table` v9 is used where sorting, selection or column visibility is needed.
7. **Charts:** recharts through shadcn Chart, lazy-loaded.
8. **Dates:** react-day-picker (shadcn Calendar) with weeks starting on Saturday, and date-fns.
9. **Testing:** Vitest with Testing Library (jsdom) for components that have behavior. Pest feature tests assert Inertia props. The Pest browser plugin (Playwright) covers journeys.
