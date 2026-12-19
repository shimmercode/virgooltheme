# VIRGOL 2.0.0 — Compatibility Report

Environment of the verified release: WordPress 6.9 (fa_IR) · WooCommerce 10.x · PHP 8.2.32 · MariaDB (server reported via `$wpdb`) · Elementor 4.4.3 + Elementor Pro 4.4.3-fa installed.

| Check | Result | Evidence |
| --- | --- | --- |
| Theme activates without WoodMart | PASS | Theme has no `Template:` header; old parent-based child theme replaced. Clean boot: HTTP 200, no fatals. |
| WordPress 6.9 | PASS | Booted storefront + admin on WP 6.9 (staging). |
| PHP 8.2 | PASS | `php -l` clean on all 136 PHP files; runtime pages fatals=0. |
| WooCommerce integration | PASS | Shop, product, cart, checkout, account pages 200; add-to-cart → checkout with real cart items verified in browser. |
| HPOS | PASS | `FeaturesUtil::declare_compatibility('custom_order_tables', …, true)` declared from theme bootstrap; HPOS status "Enabled" on dashboard; orders created/read via CRUD. |
| Elementor (optional) | PASS | All 4 widgets instantiate: `virgol_builder_template`, `virgol_category_tiles`, `vgl_motion_slider`, `virgol_products_grid`. Without Elementor, no code path references Elementor classes on the storefront. |
| RTL / fa_IR | PASS | Full RTL storefront verified at desktop + 390px mobile viewports; Persian typography (Vazirmatn/Estedad, OFL) bundled locally. |
| Database migrations | PASS | `virgol_db_version` continuity preserved; migrations 1.0.0→1.2.0 idempotent; tables verified: wallet_transactions, logs, migrations, rate_limits, favorites, price_alerts. |
| Theme switch preserves data | PASS | Wallet ledger rows, orders and settings survive switch; installer is additive (never deletes or overwrites user content). |
| REST API security | PASS | Anonymous access to `wallet/me` correctly forbidden; OTP endpoints rate-limited; builder save requires capability + nonce. |
| Mobile responsive | PASS | 390px viewport verified: header wraps correctly, search full-width, grid 2-col, drawer available. |

## Known third-party notices (not VIRGOL defects)

- `register_meta` "array items schema" notice: emitted by WooCommerce core REST controllers (`wp-content/plugins/woocommerce/src/Internal/...`), logged inside the Woo plugin. VIRGOL's own meta registrations are schema-complete (`Campaign::META_TARGETS` declares `items.type = integer`).
- `wp_delete_user()` segfault under this staging PHP build inside WooCommerce's own `deleted_user` handler — reproduced with VIRGOL hooks absent; unrelated to theme code.

## Environment-bound items (declared per reporting policy)

- SMS gateway delivery with real provider credentials (Kavenegar/SMS.ir): implemented through adapters; verified with the built-in Mock Gateway. Real-provider send requires customer credentials — isolated behind the gateway contract and logged to `virgol_logs` (channel `sms`).
- Browser matrix beyond Chromium in this sandbox (Firefox/Safari): layout verified via Chromium 1440px and 390px; no browser-specific CSS features used beyond evergreen support.
