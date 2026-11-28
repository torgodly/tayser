# i18n and RTL from day one

Retrofitting translations and right-to-left layout costs far more than building them in. Treat every UI as multi-locale and bidirectional from the first commit, even with one locale shipped.

## 1. Copy

- **No user-facing literals in code.** Every visible or announced string goes through the translation function: text nodes, `alt`, `title`, `placeholder`, `aria-label`, document titles, toast messages, confirmation dialogs, validation messages produced on the client, and empty states.
- **Allowed literals:** class names, test ids, URLs, keys, units handled by a formatter, and pure punctuation/separators.
- **Keys are stable and semantic:** domain → screen → element (e.g. `billing.invoices.empty_title`, or with namespaces `billing:invoices.empty_title`). Never use the English sentence as the key in an Arabic-first product; keys must survive copy edits.
- **Whole sentences only.** Never concatenate fragments (`t('you_have') + count + t('items')`). Use the library's placeholder syntax (e.g. `"You have {{count}} items"`). Word order differs per language.
- **Rich text** (a link inside a sentence) uses the library's component-interpolation feature, not split strings.
- **One home for all translation files** (e.g. Laravel's `lang/`), split by who renders the text: server-rendered text (validation, mail, notifications) in backend files, UI copy in frontend namespace files. Server-rendered text reaches the UI already translated; never translate it twice.
- **Use a mature i18n library** for the UI runtime (plurals, interpolation, rich text, tooling) instead of a home-grown `t()` (`package-first`).
- Missing keys fall back to the fallback locale and are reported in development, never silently shown as the raw key in production.

## 2. Plurals and grammar

- Use CLDR plural categories through `Intl.PluralRules` or the i18n library. Arabic uses all six: `zero`, `one`, `two`, `few` (n mod 100 in 3–10), `many` (n mod 100 in 11–99), `other` (e.g. 100–102, fractions). English uses `one`/`other`.
- Never write `count === 1 ? singular : plural`.
- Gendered or contextual variants get separate keys (`…_male`, `…_female`) or select-style messages.

## 3. Formatting

Create ONE formatter module and use it everywhere. Never call `toFixed`, build currency strings by hand, or call ad-hoc `toLocaleString()` in components.

| Value | API | Notes |
| --- | --- | --- |
| Numbers | `Intl.NumberFormat(locale)` | Decide the numbering system once: Latin digits (`-u-nu-latn`) or Arabic-Indic (`-u-nu-arab`); some `ar-*` locales default to different digits. |
| Money | `Intl.NumberFormat(locale, { style: 'currency', currency })` | Amounts arrive as integer minor units or decimal strings; convert at the edge, never with floats in business logic. |
| Percent | `Intl.NumberFormat(locale, { style: 'percent' })` | |
| Dates/times | `Intl.DateTimeFormat(locale, { dateStyle, timeStyle, timeZone })` | Store UTC; format in the user's time zone. Decide the calendar (`gregory` vs `islamic-umalqura`) as a product setting. |
| Relative time | `Intl.RelativeTimeFormat(locale, { numeric: 'auto' })` | "yesterday", "in 3 days". |
| Lists | `Intl.ListFormat(locale)` | "A, B and C" with correct conjunctions. |
| Sorting | `Intl.Collator(locale)` | Never sort user-visible text with `<` / default sort. |

Inputs accept both digit systems when users may type Arabic-Indic digits (normalise before validation).

## 4. Direction

- The root element always has `lang` and `dir` (`rtl` for Arabic, Hebrew, Persian, Urdu) set by the server render, so the first paint is correct. Update both when the locale changes on the client.
- Layout uses **logical properties** exclusively:

| Physical (never) | Logical (always) |
| --- | --- |
| `margin-left` / `margin-right` | `margin-inline-start` / `margin-inline-end` |
| `padding-left` / `padding-right` | `padding-inline-start` / `padding-inline-end` |
| `left` / `right` | `inset-inline-start` / `inset-inline-end` |
| `border-left` / `border-right` | `border-inline-start` / `border-inline-end` |
| `border-top-left-radius` … | `border-start-start-radius` … |
| `text-align: left/right` | `text-align: start/end` |
| `float: left/right` | `float: inline-start/inline-end` |
| `width` / `height` (when direction matters) | `inline-size` / `block-size` |

  Utility frameworks expose these as logical utilities (e.g. Tailwind `ms-*`, `pe-*`, `inset-s-*`, `text-start`, `rounded-s-*`, `border-e`).
- Flexbox and grid already follow `dir`; do not reverse them manually for RTL.
- Transforms and animations are physical: a slide-in from the inline start needs a direction-aware variant (e.g. `rtl:` modifier) or a logical animation.
- Use the `dir` variant/attribute selector only for what logical properties cannot express (transforms, background positions, asymmetric shadows, icons).

## 5. Icons and imagery

| Mirror in RTL | Never mirror |
| --- | --- |
| back/forward arrows, chevrons, "next/previous" | logos and brand marks |
| breadcrumbs separators, progress direction | media play/pause/fast-forward (they show tape direction) |
| send/reply icons that point along the reading direction | clocks, refresh/rotate, checkmarks |
| list/indent/outdent, text-align icons | images of real objects, charts' numeric axes |

Mirror with a direction-aware transform on the icon (e.g. Tailwind `rtl:-scale-x-100`; `rotate-180` turns asymmetric glyphs upside down), not with separate icon files.

## 6. Bidirectional text

- Wrap user-generated or mixed-direction values in a bidi isolate (`<bdi>`, or `dir="auto"` on the element): names, addresses, search terms, product titles.
- Values that are always LTR (phone numbers, IBANs, card numbers, emails, URLs, codes, amounts with Latin digits) render with `dir="ltr"` inside an isolate so their characters keep order in RTL text. Their inputs also use `dir="ltr"` while labels stay in the page direction.
- Never insert Unicode control characters by hand in templates.

## 7. Typography

- The font stack must include a family that covers Arabic script; Latin-only fonts fall back to inconsistent system fonts. Use the design system's chosen Arabic family.
- Arabic needs more line height than Latin; avoid fixed heights on text containers.
- Never letter-space (`tracking`) or force uppercase on Arabic text: it breaks joining.
- Allow text expansion (some languages run 30–40% longer); avoid fixed widths on buttons and labels.

## 8. Verification

- Every screen is checked in both directions (`ltr` and `rtl`) before done; add an RTL story/screenshot/test case for new shared components.
- Use a pseudo-locale or the longest locale in development to find untranslated strings and truncation.
- Lint fails on literals in markup and on physical CSS utilities (see the pack's enforcement).
