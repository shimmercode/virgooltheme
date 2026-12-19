# Changelog — VIRGOL (unified theme)

Format: this changelog starts at the unified single-theme product. Historical entries for the six-package product line (Core 1.0.0 → 1.2.0 and the package releases) are preserved in the legacy repositories and release archives; they are **internal history**, not part of the customer-facing product anymore.

## 2.0.0 — 2026-12-18

**The unified release.** Everything ships inside one WordPress theme: storefront, builders, Motion engine, Iranian capability modules, unified Persian RTL administration.

### Added

- Single installable theme `virgol-theme-2.0.0.zip` (WP theme uploader path verified by `Theme_Upgrader`).
- Design system: global tokens (color/typography/spacing/radius/shadows/breakpoints), component library, Persian fonts (Vazirmatn), RTL-first.
- Header & Footer builders with multi-layout surfaces, sticky/transparent behaviour, announcement bar, mega menu (auto product-category mega with children), mobile off-canvas drawer.
- Product card engine: hover gallery, sale badge, wishlist, quick view, variable-product support — all data-driven from WooCommerce.
- Shop archive: grid/list, AJAX filters, live search (REST), toolbar, active-filter chips.
- Visual Builder: canvas editor (add/remove/duplicate/reorder layers, select, inspector, undo/redo, responsive modes, display conditions, template library, import/export) with server-rendered frontend output.
- Motion Slider engine: scenes, layers, keyframes, easing, in/out animations, duration timeline, touch slider; frontend output reflects saved documents.
- Elementor integration: 4 native widgets (Builder Template, Category Tiles, Motion Slider, Products Grid) — soft dependency.
- Iranian modules (independently toggleable via the module registry): SMS OTP auth (+ Mock gateway), geo/provinces, address book, invoicing, postal label, order tracking, wallet (append-only ledger + solvency + idempotency + audited admin adjustments), loyalty, live search engine, customer dashboard, warranty, favorites, account security, campaigns, abandoned cart, price alerts, bundles.
- Demo importer & purge (tag-scoped, idempotent, data-safe) with dashboard buttons.
- Unified Persian RTL admin dashboard (overview, modules, settings, logs, Visual Builder) under a single menu.
- HPOS support (orders stored HPOS-first; verified with real order operations).

### Fixed (this verification round, pre-GA)

- Demo Motion Slider scenes were written to a legacy meta key (`_vgl_scenes`) while the renderer reads the canonical key — the demo hero rendered empty. Now persists through the official slider document writer. (`40a162d`)
- Builder/slider documents stored JSON with `\uXXXX` escapes, which WordPress meta storage unslashes on write — Persian text corrupted. Documents now stored with `JSON_UNESCAPED_UNICODE`. (`40a162d`)
- Visual Builder container components referenced a renderer class through the wrong namespace; every section/columns render failed silently. Fixed to the `Render` namespace FQN. (`40a162d`)
- Persian-digit conversion corrupted HTML character references in prices (`&#36;` → invalid entity rendered as raw text). Digit conversion is now entity-aware. (`2b98c08`)

### Security & data

- Nonce + capability checks on every admin-post/REST mutation; direct file access guards; sanitize/escape on all outputs.
- Wallet ledger is append-only: no UPDATE/DELETE paths exist for balance rows; balance is the SUM of deltas; overdraft rejected outside audited admin adjustments.
- Demo purge is meta-tag scoped; users, orders, wallet ledgers and untagged content are never touched.

### Known limits (declared)

- Real SMS/payment provider delivery requires customer credentials (Mock/COO paths verified); performance benchmarking and multi-site not exercised in this QA round — see `docs/TEST-REPORT.md` §6.

## Historical (internal, for traceability)

- virgol-core 1.0.0 → 1.2.0 (canonical Git history and release archives preserved; canonical schema v1.2: InnoDB, utf8mb4, versioned migrations).
- Legacy package releases (child, visual-builder, elementor, modules, motion-slider) — superseded by this unified theme; kept only as development history.
