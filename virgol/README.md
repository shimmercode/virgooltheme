# VIRGOL — Independent Complete WordPress & WooCommerce Theme

**Version 2.0.0** · Persian (fa-IR) · RTL-first · One theme, one installation, one unified experience.

VIRGOL is a complete, independent, production-ready WordPress e-commerce theme. It combines the design and e-commerce patterns of WoodMart 7.5.1 and the Iranian storefront capabilities of ParsKala 3.9.9 into a single unified product — rebuilt on VIRGOL's own architecture. VIRGOL does **not** require WoodMart, any parent theme, or any companion plugin.

## What ships in the box

| Area | Capabilities |
| --- | --- |
| Storefront | Header (announcement bar, logo, live search, account/wishlist/cart), mega menu, mobile drawer, footer builder output, services strip, payment marks, Jalali copyright |
| WooCommerce | Product cards (grid/list), shop archives with sidebar filters (category, price, stock, sale, attributes), AJAX filtering engine, sorting, live search, single product layout (gallery | summary), tabs, related, cart, checkout (two-column grid), account area |
| Visual Builder | Canvas editor with component library, drag & drop, inspector, undo/redo, responsive preview, save/restore, display conditions, template CPT + REST API |
| Motion Slider | Scene-based slider engine, per-scene keyframe timeline (opacity/translate/scale/rotate), autoplay, easing, front-end renderer |
| Elementor (optional) | VIRGOL Products Grid, Category Tiles, Motion Slider, Builder Template widgets — activate only when Elementor is present |
| Iranian modules | SMS OTP authentication (rate-limited, hashed, session-bound, mock gateway for staging), wallet with append-only ledger (solvency + idempotency laws), loyalty points/tiers/referral, invoicing + postal labels, order tracking, Iran province/city data, Jalali dates, Persian digits, favorites, price alerts, bundles, campaigns, warranty, abandoned carts |
| Admin | Unified Persian RTL dashboard (overview, quick access to all areas, diagnostics, audit trail), module manager, settings, logs, demo importer |

## Quick start (Persian guide inside)

1. WordPress Admin → Appearance → Themes → Add New → Upload Theme → `virgol-theme.zip` → Install → Activate.
2. Install the WooCommerce plugin if you have not already; VIRGOL declares full WooCommerce + HPOS support.
3. Open **پیشخوان ویروگل** (VIRGOL dashboard) in the admin menu.
4. Click **وارد کردن محتوای دمو** to create a complete demo store (products, categories, slider) — removable in one click.
5. Customize everything from the dashboard tiles: theme settings, visual builder, motion slider, wallet, loyalty, OTP/SMS, invoicing.

Full Persian guides: [docs/INSTALL-fa.md](docs/INSTALL-fa.md) · [docs/CONFIGURATION-fa.md](docs/CONFIGURATION-fa.md)

## Requirements

- WordPress 6.5+ (tested up to 6.9)
- PHP 7.4+ (tested on 8.2; recommended 8.2/8.3)
- WooCommerce 8.x–10.x (HPOS supported and declared)
- MySQL 5.7+/MariaDB 10.4+

## Architecture (internal, not customer-facing)

```
virgol-theme/
├── app/          Core infrastructure: container, settings, migrations, REST,
│                 permissions, SMS manager, design tokens, Jalali, HPOS, admin
├── inc/          Storefront services: chrome renderer, mega walker, home sections,
│                 shop filters/search/toolbar, asset pipeline, theme setup
├── builder/      Visual builder: canvas editor, component registry, renderer, REST
├── slider/       Motion slider: scenes, keyframes, editor, engine JS
├── modules/      Iranian capability modules (wallet, loyalty, OTP, invoice, …)
├── integrations/ Elementor widgets (soft dependency)
├── woocommerce/  Template overrides (cards, single product, checkout grid)
├── templates/    Template partials
├── assets/       Fonts (Vazirmatn/Estedad, OFL), CSS/JS storefront bundles
├── languages/    Translation files
└── docs/         Installation, configuration, compatibility, test reports
```

Historical note: the six packages of the 1.x architecture remain traceable in
git history (`virgol` monorepo, releases 1.0.0–1.2.1). Their code now lives
inside this theme as internal modules; their database schema, settings keys and
REST namespaces are preserved for continuity.

## License

GPL-2.0-or-later. Bundled fonts: Vazirmatn and Estedad (SIL Open Font License — see `assets/fonts/OFL-LICENSE.txt`).
