# Changelog

All notable changes to VIRGOL are documented here. The format follows
Keep a Changelog; the project uses semantic versioning.

## [0.1.0] — 2026-12-19

### Added

**Core**
- Theme bootstrap (`functions.php` + `inc/Core`) with a PSR-4 autoloader, a small
  service container, a module registry and compatibility gates for PHP,
  WooCommerce, Elementor, Elementor Pro and HPOS.
- Settings schema (`inc/Options/Schema.php`) as the single source of truth for
  defaults, validation, admin controls and design tokens.
- Options store with per-field sanitisation, memoisation and default seeding on
  activation.

**Design system**
- Token generator producing CSS custom properties for colour, typography,
  spacing, radius, shadow, container width, motion and easing.
- Three font presets including a self-hosted Persian font (Vazirmatn, OFL).
- RTL stylesheet; logical CSS properties used across components.

**Header / footer**
- Declarative header layouts (classic, centered, minimal) with sticky and
  transparent modes, search panel, account/wishlist/cart actions and an
  off-canvas mobile navigation.
- Footer layouts (4 columns, 3 columns, minimal) plus four footer widget areas.
- Inline SVG icon set and a filterable element/layout registry.

**Commerce**
- WooCommerce integration layer with wrappers, grid density, shop toolbar,
  grid/list switching, cart drawer fragments, AJAX quick view, wishlist
  (user meta for members, cookie for guests) and variation swatch dots.
- Canonical `Virgol\Woo\ProductCard` renderer shared by the archive and widgets.

**Elementor**
- VIRGOL widget category, base widget with shared controls, `Products` grid
  widget (real WooCommerce queries) and `Section title` widget.

**Admin**
- Appearance → VIRGOL control centre: schema-driven tabs, validated saving,
  reset-to-defaults and a live system-status screen.

**Assets**
- Token-driven base stylesheet, WooCommerce stylesheet loaded only on commerce
  screens, admin stylesheet, and a dependency-free interaction script
  (drawers, search, quick view, wishlist, view switching, cart fragments).

**Docs**
- Project audit set under `docs/project` (baseline, source inventory, licence
  audit, dependency map, existing-theme audit, blockers, roadmap).

### Known limitations

- WooCommerce and Elementor could not be executed in the build sandbox; their
  integrations are implemented and statically verified but not yet runtime
  tested. See `docs/project/BLOCKERS.md`.
- The demo importer, wallet/OTP/shipping modules, SEO/performance audits and the
  full browser QA matrix from the directive are not part of this build yet.
