# Assets & caching

## Images

| Rule | Detail |
|---|---|
| Always declare dimensions | `width` + `height` attributes, or CSS `aspect-ratio` on the container. Prevents CLS. |
| Serve responsive sizes | `srcset` + `sizes`. Never ship a 2000 px image into a 300 px slot. |
| Use modern formats | AVIF or WebP with a JPEG/PNG fallback when needed. SVG for icons and illustrations. |
| Lazy-load below the fold | `loading="lazy"` + `decoding="async"` on images not visible at first paint |
| Treat the LCP image specially | **Never** lazy. `fetchpriority="high"` (on at most 1–2 images). Its URL is in the initial HTML, or preloaded if CSS or JS references it. |
| Avatars and thumbnails | Generate fixed-size conversions on upload (e.g. 64, 128, 256 px). Don't resize in the browser. |
| Size budgets | Hero/LCP ≤ 200 KB, content images ≤ 100 KB, thumbnails ≤ 30 KB (compressed) |
| User uploads | Strip metadata, re-encode, and generate conversions in a **background job** |

```html
<img src="/img/hero-800.avif"
     srcset="/img/hero-400.avif 400w, /img/hero-800.avif 800w, /img/hero-1600.avif 1600w"
     sizes="(min-width: 1024px) 50vw, 100vw"
     width="800" height="450" fetchpriority="high" alt="…">

<img src="/img/card.webp" width="320" height="180" loading="lazy" decoding="async" alt="…">
```

## Video & embeds

- Use `preload="none"` (or `metadata`) plus a `poster` image with dimensions. No autoplay with sound.
- Third-party embeds (maps, video players, chat widgets): render a lightweight **facade** (static
  preview plus a button) and load the real embed on interaction.

## Fonts

| Rule | Detail |
|---|---|
| ≤ 2 families, ≤ 4 font files on first load | Every weight and style is a separate download. Consider a variable font when using ≥ 3 weights. |
| Use WOFF2 and self-host or use a privacy-friendly CDN | Self-hosting avoids an extra connection and third-party tracking |
| Cover the product's scripts | For an Arabic-first product, the primary family **must** include Arabic glyphs. Subset per script with `unicode-range` (Arabic + Latin). |
| Preload only the primary above-the-fold weight | Preloading every weight competes with the LCP image and CSS |
| `font-display: swap` (body text) or `optional` (non-critical) | Text is visible immediately |
| Metric-matched fallback | `size-adjust`, `ascent-override`, and `descent-override` on the fallback `@font-face` keep swap shift near zero |

## JavaScript & CSS delivery

- **Split by route.** Each page loads only its own code plus the shared runtime.
- **Lazy-load heavy widgets** that aren't needed for first paint (charts, rich-text editors, maps,
  PDF viewers, large date or locale data). Trigger on visibility or interaction, and show a skeleton.
- **Before adding a dependency:** check its gzip size and whether it is tree-shakeable ESM,
  whether the platform or an existing dependency already covers it, and whether it ends up in the
  initial bundle. Follow [package-first](../../package-first/SKILL.md), but a package isn't free.
- **No duplicate libraries** (two date libraries, two icon sets, two copies of the same package at different versions).
- **Icons:** import individual icons (tree-shaken). Never import a whole icon set.
- **Third-party scripts** (analytics, chat, A/B testing): load `async`/`defer` after the page is
  interactive, behind consent when required. Each one needs an owner and a measured cost.
- **CSS:** use a utility or atomic approach with unused-style purging. Inline only truly critical
  CSS. Don't block render on non-critical stylesheets.

## Caching layers

| Layer | Holds | TTL / policy | Invalidation |
|---|---|---|---|
| Browser HTTP cache: hashed static assets | JS, CSS, fonts, images with a content hash in the file name | `Cache-Control: public, max-age=31536000, immutable` | A new hash on every build |
| Browser HTTP cache: HTML / app responses | Pages, page data | `no-cache` (revalidate) or `private`; never `public` for user-specific responses | ETag / Last-Modified |
| CDN / edge | Static assets, public pages, public images | Long for hashed assets, short for public HTML | Purge on deploy or content change |
| Client data cache (prefetch, SWR) | Recently fetched page data | 30 s – 5 min; stale-while-revalidate | Tag-based flush after related writes; flush on logout |
| Server application cache | Computed values, expensive aggregates, external API responses | Explicit TTL; stale-while-revalidate for hot keys | Event-driven forget on write, plus the TTL as a safety net |
| Database | Indexes, summary or rollup tables for dashboards | Updated by jobs or triggers | Recompute on schedule or event |

### Cache rules

1. Every cache entry has an **owner** (the code that writes it), a **TTL**, and an
   **invalidation trigger**. Document non-trivial ones in the living docs.
2. Keys include every dimension that changes the value: **locale** (ar/en), tenant, user or role,
   currency, feature flags. A missing locale in a key serves Arabic users English.
3. NEVER put per-user or permission-filtered data in a shared or public cache layer.
4. Protect hot keys from stampedes (lock while recomputing, or serve stale while one worker refreshes).
5. Cache **after** measuring. A cache hides the real problem (missing index, N+1) and adds invalidation bugs.
6. Flush client caches on logout and on account or tenant switch.

### Compression & transport

- Use Brotli (or gzip) for all text responses (HTML, JSON, JS, CSS, SVG). Don't compress images or WOFF2 again.
- Use HTTP/2 or HTTP/3. Don't concatenate or domain-shard as you would for HTTP/1.
- Preconnect (`<link rel="preconnect">`) only to origins needed for first paint (≤ 2–3).
