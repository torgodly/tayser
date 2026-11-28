# Design-to-code anti-patterns

Contents: 1 Layer transcription · 2 Canvas coordinates · 3 Frozen frame · 4 Hex leak ·
5 Inlined text style · 6 Look-alike component · 7 Fake control · 8 Size as semantics ·
9 Spacer elements · 10 Picture of text · 11 Baked-in copy and data · 12 Copy-paste items ·
13 Trace residue · 14 Physical directions · 15 Pixel nudging · 16 Happy path only ·
17 Hover-only and invisible focus

Each one looks right in Figma's frame and fails in real use. Name the ones you see in the
reference code before writing ([SKILL](../SKILL.md) Step 3). Snippets use JSX with Tailwind-style utilities,
the MCP's default notation; `t()`, `Button`, and the token names stand for the project's own.
The residue scan (`scripts/scan-design-residue.mjs`) catches 2, 4, 5, 13, and part of 1, 3, and 9.

## 1. Layer transcription (div soup)

One element per layer, a wrapper per group. Bloated DOM, no semantics, fragile layout.

```jsx
// Bad
<div><div><div className="flex"><div><p>Invoices</p></div></div></div></div>
// Good: one element per meaning, layout, or box
<header className="flex items-center justify-between"><h1>{t('invoices.title')}</h1></header>
```

## 2. Canvas coordinates

Absolute positions copied from the canvas. Breaks at any other width or with longer text.

```jsx
// Bad
<div className="relative h-[812px]">
  <h1 className="absolute left-[24px] top-[96px]">…</h1>
  <form className="absolute left-[24px] top-[160px]">…</form>
</div>
// Good: normal flow; absolute only for a true overlay
<main className="flex flex-col gap-8 px-6 py-12"><h1>…</h1><form>…</form></main>
<div className="relative"><Avatar /><span className="absolute -top-1 -inset-e-1 size-3 rounded-full bg-success" /></div>
```

## 3. Frozen frame

Fixed pixel widths and heights from a single frame. Overflows on phones, clips Arabic text.

```jsx
// Bad
<aside className="w-[342px] h-[420px]">…</aside>
<button className="w-[120px] h-[40px]">…</button>
// Good: fluid with limits; the control keeps its height from the kit
<aside className="w-full max-w-sm">…</aside>
<Button>…</Button>
```

## 4. Hex leak

Raw colors and off-scale numbers. Dark mode, rebrands, and contrast fixes then miss them.

```jsx
// Bad
<div className="bg-[#F3F4F6] text-[#6B7280] p-[18px] rounded-[10px]">
// Good: tokens by role (18 px → spacing step 4 as drift, or ask)
<div className="bg-muted text-muted-foreground p-4 rounded-lg">
```

## 5. Inlined text style

Figma font strings and pixel font sizes per element. The type scale drifts screen by screen.

```jsx
// Bad
<p className="font-['Inter:Semi_Bold',sans-serif] text-[18px] leading-[28px]">…</p>
// Good: the typography token; the family lives in the theme
<h2 className="text-lg font-semibold">…</h2>
```

## 6. Look-alike component

Rebuilding a button, input, or badge from frames although the kit has it, or ignoring Code
Connect. Variants, states, focus, and RTL are lost.

```jsx
// Bad
<div className="flex h-10 items-center rounded-md bg-primary px-4 text-primary-foreground">{t('save')}</div>
// Good
<Button>{t('common.save')}</Button>
```

## 7. Fake control

A clickable `div`, link-colored text without `href`, an "input" drawn as a box.

```jsx
// Bad
<div onClick={openInvoice}>{invoice.number}</div>
<span className="text-primary underline">{t('terms')}</span>
// Good: the native element (or the kit component built on it)
<Link href={invoiceUrl}>{invoice.number}</Link>
<button type="button" onClick={openDialog}>…</button>
```

## 8. Size as semantics

Heading levels chosen by font size, or every text a `<p>` because Figma has no roles.

```jsx
// Bad: the page title is a p; a section title is h1 because it is large
<p className="text-2xl font-bold">{t('invoices.title')}</p>
<h1 className="text-xl">{t('invoices.recent')}</h1>
// Good: level from the outline, look from the token
<h1 className="text-2xl font-bold">{t('invoices.title')}</h1>
<h2 className="text-xl">{t('invoices.recent')}</h2>
```

## 9. Spacer elements

Empty frames copied as elements to create space.

```jsx
// Bad
<Title /><div className="h-6" /><Filters /><div className="h-4" /><Table />
// Good: the parent owns the spacing
<div className="flex flex-col gap-6"><Title /><Filters /><Table /></div>
```

## 10. Picture of text

Text flattened into an image, or the design screenshot used as an asset. It cannot be
translated, resized, mirrored, or read by screen readers.

```jsx
// Bad
<img src={heroWithHeadline} alt="" />
// Good: live text over (or beside) the image; flag the flattened layer to the designer
<section className="relative">
  <img src={heroUrl} alt="" width={1440} height={640} className="h-auto w-full object-cover" />
  <h1 className="absolute inset-x-6 bottom-8 text-4xl font-bold text-primary-foreground">{t('home.headline')}</h1>
</section>
```

## 11. Baked-in copy and data

The design's sample text and numbers written as literals.

```jsx
// Bad
<p>Ahmed Ali</p><p>LYD 1,250.000</p><p>Lorem ipsum dolor…</p>
// Good: copy through t(), data from props, values through the formatter
<p><bdi>{customer.name}</bdi></p>
<p>{formatMoney(balance.amountMinor, balance.currency, locale)}</p>
```

## 12. Copy-paste items

Each repeated card or row written out by hand because the frame shows three of them.

```jsx
// Bad
<Card title="Invoices" … /><Card title="Payments" … /><Card title="Refunds" … />
// Good: render from data; the list element carries the semantics
<ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
  {stats.map((stat) => <li key={stat.key}><StatCard stat={stat} /></li>)}
</ul>
```

## 13. Trace residue

Leftovers from the export.

```jsx
// Bad
<div data-node-id="12:40" data-name="Card" className="box-border content-stretch size-full shrink-0">
  <img src="http://localhost:3845/assets/9f2c…png" />
// Good: no Figma ids, no export-only utilities, project asset files only
<article className="rounded-xl bg-card p-5">
  <img src={illustrationUrl} alt="" width={240} height={160} />
```

## 14. Physical directions

Left and right copied from an LTR frame, or rows reversed by hand for RTL.

```jsx
// Bad
<div className="flex flex-row-reverse pl-4 text-left"><ChevronRight /></div>
// Good: logical utilities; flex follows dir; directional icons mirror
<div className="flex ps-4 text-start"><ChevronRight className="rtl:-scale-x-100" /></div>
```

## 15. Pixel nudging

Magic offsets, negative margins, and transforms to make the screenshot overlay match. They
hide a wrong structure and break at the next content change.

```jsx
// Bad
<span className="relative top-[3px] -ms-[2px]">…</span>
// Good: fix the alignment at the parent
<div className="flex items-center gap-2">…</div>
```

## 16. Happy path only

Only the state the frame shows: no loading, empty, error, disabled, or long content.

```jsx
// Bad
<ul>{invoices.map(renderRow)}</ul>
// Good: every state from the shared components (performance-ux, four async states)
{invoices.length === 0
  ? <EmptyState title={t('invoices.empty_title')} action={<Button>{t('invoices.create')}</Button>} />
  : <ul>{invoices.map(renderRow)}</ul>}
```

## 17. Hover-only and invisible focus

Actions that appear only on hover, and focus outlines removed because the design has none.

```jsx
// Bad
<div className="opacity-0 hover:opacity-100"><IconButton … /></div>
<button className="outline-none">…</button>
// Good: always visible on touch; with a fine pointer, on hover and on keyboard focus; kit focus ring kept
<div className="pointer-fine:opacity-0 pointer-fine:group-hover:opacity-100 pointer-fine:group-focus-within:opacity-100"><IconButton label={t('row.actions')} /></div>
<Button>…</Button>
```
