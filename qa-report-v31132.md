# QA Report — v3.11.32 WooCommerce Single Product Layout

Date: 2026-12-02
Scope: WooCommerce single product pages (B2B `b2b-website`, B2C `b2c-store`)
Targets: 1440 / 1024 / 390 px

## What changed

- `style.css` adds a `.hireai-wc-scope`-scoped block so only WooCommerce single product pages get the new container, prose, and related-product rules. The global `.container` is untouched.
- `woocommerce/single-product.php` wraps `the_content()` in `.product-single__description-body` so mobile tables can scroll inside the description without making the page scroll horizontally.
- Version `style.css` 3.11.31 → 3.11.32.

Key selectors:

- `.hireai-wc-scope .container` — `max-width:min(100%,1280px)`, centered, `padding-inline:clamp(20px,4vw,48px)`.
- `.hireai-wc-scope .product-single__description` and `-body` — `max-width:100%`, overflow wrapping, removes the old 900px cap.
- `.hireai-wc-scope .product-single__description h2/h3` — serif, 26–28px H2, 3px `#E9C176` left rule, `40px 0 18px` spacing.
- `.hireai-wc-scope .product-single__description table` — `width:100%`, fixed layout, `#E8E5DF` borders; th/td padding 11px 12px, break-word, vertical top.
- `.hireai-wc-scope .related.products ul.products` — `repeat(3,minmax(0,1fr))`, `gap:var(--gutter)`, list reset.
- `.hireai-wc-scope .related.products .product-card` — `width:auto`, media height `clamp(220px,24vw,260px)`.
- Breakpoints: related 2 columns at ≤1024, 1 column at ≤767; product single-column at ≤1024; tables scroll inside `.product-single__description-body` at ≤767.

## Measured results (Playwright preview of live pages + injected v3.11.32 CSS)

| Viewport | Page scrollWidth / innerWidth | Container | Description | Summary | Related columns | Media height |
| --- | --- | --- | --- | --- | --- | --- |
| 1440 | 1440 / 1440 | left 80, right 1360, width 1280, padding 48px | left 128, right 1312 | left 845.3, right 1312 | 3 × 373.3px | 260px |
| 1024 | 1024 / 1024 | width 1024, padding 40.96px | left 41, right 983 | left 41, right 983 | 2 × 455px | 245.8px |
| 390 | 390 / 390 | width 390, padding 20px | left 20, right 370 | left 20, right 370 | 1 × 350px | 220px |

- Table layout is `fixed` at all three widths; computed header border is `rgb(232,229,223)`.
- At 390 the description body is 350px wide with a 560px table scroll area; `document.documentElement.scrollWidth` remains 390.
- B2B and B2C both produce the same container, table, summary, and related-grid measurements.

## Regression checks

Injected the same CSS block into these pages at 1440 and 390 and compared before/after DOM geometry:

- Home: `https://hireaipeople.com/zh/home/` — identical.
- Shop list: `https://hireaipeople.com/shop/` — identical.
- Solutions: `https://hireaipeople.com/zh/ai-solutions/` — identical.
- Cases: `https://hireaipeople.com/zh/cases-insights/` — identical.

All pages report `scope=false` (no `.hireai-wc-scope`) and unchanged container/typography geometry.

## Product-design audit

Strengths:

- Description and summary now share the same 1280px content frame, removing the left-edge and right-edge clipping.
- Table borders and surfaces match the Aether Luxe palette (`#F4F3F3` header, `#E8E5DF` lines, gold heading rule).
- Related products now read as a proper 3/2/1 card grid and remain aligned with the description container.

Residual issues (pre-existing, outside this fix):

- The WooCommerce add-to-cart button on these pages still uses a lavender default style rather than the site gold button style.
- One related card on the B2B page has no image; the card layout is correct, but the missing product image is a content issue.
- On mobile the table scroll area has no visible scrollbar affordance. Keyboard scrolling should be checked in a real browser; screenshots alone cannot confirm it.

Accessibility limits:

- This audit checks rendered layout and overflow from screenshots and DOM measurements. It does not test screen-reader order, focus visibility, or keyboard-only table scrolling.
- No full WCAG compliance claim is made.

## Screenshots

Saved in `qa-screens/wc-single-v31132/` (WebP):

- `b2b-1440-top.webp`, `b2b-1440-full.webp`
- `b2b-1024-top.webp`, `b2b-1024-full.webp`
- `b2b-390-top.webp`, `b2b-390-full.webp`
- `b2c-1440-top.webp`, `b2c-1440-full.webp`
- `b2c-1024-top.webp`, `b2c-1024-full.webp`
- `b2c-390-top.webp`, `b2c-390-full.webp`

## Verification commands

- `php -l` across 177 PHP files: all pass.
- Forbidden CDN / Material Symbols check: 0 matches.
- `^function` count: 182 (unchanged); all 10 required helpers present.
- Full-repo `<h1` count: 22 (unchanged).
