# Demo library

A demo exists only when **both** are true: its manifest validates
(`DemoLibrary::validate()`) and an import has been executed and verified
(`DemoLibrary::import()` records the id in `virgol_demo_active`). A row in a list is
not a demo.

## Status

| Demo | Identity | Status |
|------|----------|--------|
| `virgol-classic` | Blue brand, Vazirmatn typography, search-centred header, four-column footer | **Implemented and verified** (gate step 15) |

### Planned identities (not implemented, not counted anywhere)

These are briefs, not demos. Each needs its own palette, typography, header/footer
layouts, navigation, pages and content before it can move to the table above.

1. `virgol-minimal` — near-monochrome, single-column, no mega menu.
2. `virgol-marketplace` — multi-vendor feel, dense grid, category-first navigation.
3. `virgol-fashion` — editorial serif headings, tall imagery, overlay product cards.
4. `virgol-electronics` — specification-driven cards, comparison-heavy navigation.
5. `virgol-beauty` — soft palette, rounded corners, wellness typography.
6. `virgol-home` — large lookbook banner, room-based categories.
7. `virgol-digital` — dark palette, licence/badge emphasis.
8. `virgol-organic` — muted greens, kraft texture, trust-first footer.
9. `virgol-luxury` — gold accents, generous spacing, transparent header.
10. `virgol-kids` — playful accents, large type, rounded shapes.
11. `virgol-sports` — high-contrast, bold weights, sale-led navigation.
12. `virgol-bookstore` — typographic hierarchy, author/category navigation.
13. `virgol-pharmacy` — clinical clarity, prescription flows, trust badges.
14. `virgol-b2b` — table-like product listing, quote-oriented actions.

## Manifest contract

Required keys: `id`, `name`, `palette.primary` (6-digit hex), `typography`,
`header.rows.main.components`, `footer.columns`, `menu.items`, `pages`.

Optional: `requires.woocommerce` (product content), `description`, `version`.

## Import behaviour

- Design identity → `design.*` settings (palette, primary/secondary, font, size, radius).
- Header and footer → layouts under id `demo-<demo>` with `conditions: all` and
  `fallback: true`, so the demo header/footer is what visitors see.
- Navigation → one menu named `VIRGOL Demo Menu`, assigned to `virgol-primary`;
  two-pass creation (items first, then parents by title).
- Pages → matched by slug; never duplicated.
- Product content → only when WooCommerce is active; otherwise reported in
  `skipped` and never fabricated.
- Re-import is idempotent: layouts overwritten by id, menu reused, pages matched,
  item count stable.
