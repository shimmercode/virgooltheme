# SOURCE INTAKE REPORT

> Phase-1 deliverable for directive §2 ("Verify uploaded sources").
> Date: 2026-12-19 · Branch: `arena/72f399f0-virgooltheme` · Supersedes `SOURCE-ACCESS-AUDIT.md` (which recorded "sources not present" — that verdict is now obsolete).

## 1. Where the sources actually were

The five archives were uploaded through the GitHub web UI to **`shimmercode/virgooltheme` `main`**, i.e. to the *public repository root*, in four commits (`c6b267d`, `e4ee6f7`, `4dbc09e`, `e2625cf`) — not to any `sources/` folder. The working branch had never fetched them, which is why the earlier access audit found nothing. They are now merged into the working branch with `git merge --no-ff origin/main` (no reset, `cf09832` and `fe1d47a` preserved).

Files received, at repository root:

| File | Bytes | `unzip -t` |
|---|---:|---|
| `woodmart.zip` | 18,796,479 | OK (4215 entries) |
| `parskala-main-3.9.9.zip` | 19,527,265 | OK (40 entries) |
| `elementor.4.4.3.zip` | 24,823,714 | OK (4455 entries) |
| `elementor-pro-4.4.3-fa.zip` | 3,738,039 | OK (1860 entries) |
| `virgol-theme-2.0.0.zip` | 1,584,302 | OK (269 entries) |

Checksums: `SOURCE-CHECKSUMS.txt`. Nested archive discovered and re-extracted: `parskala-main-3.9.9.zip` → `theme_package/Theme/parskala3.9.9.zip` (+ `parskala-child.zip`). Extracting only the outer package yields no theme at all.

**Not received:** the `woodmart-core` plugin (required by WoodMart 1.0.43+ core constant), and WooCommerce itself. Both are real dependencies, recorded in `SOURCE-DEPENDENCY-MAP.md`, not upload gaps to re-request silently — see §6.

## 2. Inventory

| Package | Files | PHP | JS | CSS | JSON | Translations | WC templates | Encoded PHP |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| WoodMart (AbzarWP build) | 3,680 | 830 | 379 | 487 | 927 | 3 | 70 | **8** |
| Elementor 4.4.3 | 3,710 | 2,267 | 681 | 401 | 76 | 0 | – | 0 |
| Elementor Pro 4.4.3 (fa) | 1,429 | 937 | 176 | 247 | 7 | 2 | – | 0 |
| ParsKala 3.9.9 | 2,352 | 1,617 | 115 | 95 | 13 | 52 | 118 | **15** |
| VIRGOL 2.0.0 | 198 | 136 | 15 | 18 | 0 | 2 | 3 | **0** |

Structural detail:

- **WoodMart** — root `abzarwp/ css/ fonts/ header-elements/ images/ inc/ js/ languages/ woocommerce/`; `inc/` = 2,709 files (1,961 under `inc/admin`), plus `inc/{classes,configs,integrations,modules,plugins,shortcodes,template-tags,widgets}`; `header-elements/` = 23 element types (logo, cart, burger, account, compare, categories, html-block, …); 51 shortcodes; 150 PHP files referencing Elementor, including `inc/integrations/elementor/` with template library; 16 demo-importer files under `inc/admin/modules/import/`; 12 font families; header builder present as **`inc/modules/header-builder/`** (34 PHP files) driving the 23 element types in `header-elements/`; mega menu in `inc/modules/mega-menu-walker/` + `inc/integrations/elementor/elements/class-mega-menu.php`; brands in `inc/integrations/woocommerce/modules/brands.php`; mini-cart/drawer in `woocommerce/cart/mini-cart.php` + `js/scripts/wc/cartWidget.js`. The theme's feature set is intact — the only foreign component is the injected `abzarwp/` module.
- **ParsKala** — root carries a **licence-check file `RTL_License_634adbbc671cf2c4.php`** and 15 ionCube-encrypted files including **`functions.php`** itself ("Encrypted by www.Rtl-Theme.com", 2025-10-05), `inc/auth/auth.php`, `inc/auth/PRK_OTP_Firewall.php`, `inc/includes/functions-send-order.php`, `inc/modules/national-guard/national-guard.php`, `inc/PRKSMSApp/*`, `inc/parskala-story/*`, `inc/prkwoocfem/*`. Modules present as directories: `auth, codestar-framework, elementor, factor-pars, modules, next_shopping, parskala-story, prk-size-guide, prk-sms, prkwoocfem, order-track, whishlist-pars, woo-quick-view, woocomerce_functions, woocommerce-group-attributes`, plus `woocommerce/` (118 templates), `dokan/`, `vendor/`, 11 fonts. Demo content: 9 `home-elementor/*.json`, 9 `options/*.json`, `other-page/*.json`.
- **Elementor / Pro** — standard GPL distributions; Pro declares `Requires Plugins: elementor`, `ELEMENTOR_PRO_REQUIRED_CORE_VERSION '4.2'`, recommended `4.4`.
- **VIRGOL 2.0.0** — a **complete standalone theme, entirely unencoded**: `app/` (46 PHP: Admin, Contracts, Database, DesignSystem, Events, Logging, Packages, Localization, REST, Sms, Compatibility, Assets, Permissions), `builder/` (16 PHP: Editor, Modules, PostType, Render, Schema, Shop, Product), `slider/` (8 PHP), `integrations/{WidgetRegistrar.php, Widgets/*}` with 4 Elementor widgets (ProductsGrid, CategoryTiles, MotionSlider, BuilderTemplate), **`modules/Modules/` with 18 commerce modules** (Wallet, OtpAuth, Loyalty, Invoicing, Campaign, OrderTracking, AddressBook, Favorites, PriceAlert, Warranty, Bundle, AbandonedCart, PostalLabel, GeoIran, SearchEngine, SmsAdapters, CustomerDashboard, AccountSecurity), 3 WooCommerce template overrides, `docs/` (INSTALL, COMPATIBILITY, DEMO-IMPORTER, TEST-REPORT), `languages/`.

## 3. Version verification (filename ≠ version)

| Package | Filename claim | Header detected | Author | Text domain |
|---|---|---|---|---|
| WoodMart | 7.5.1 | 7.5.1 | **AbzarWP.Com** | `woodmart` |
| ParsKala | 3.9.9 | 3.9.9 | مسیر وردپرس / حسین اسماعیلیان | `parskala` |
| Elementor | 4.4.3 | 4.4.3 (`ELEMENTOR_VERSION`) | Elementor Ltd. | `elementor` |
| Elementor Pro | 4.4.3 | 4.4.3 (`ELEMENTOR_PRO_VERSION`) | Elementor Ltd. | `elementor-pro` |
| VIRGOL | 2.0.0 | 2.0.0 | VIRGOL Team | `virgol` |

All five filenames match their headers. The problem is not the version number but *whose* build WoodMart is (see §4).

## 4. Runtime verification (not static analysis)

Probes were run in a real WordPress 7.2 (SQLite) with PHP 8.3 via the existing harness (`node tests/harness/{php,render}.mjs`), no WooCommerce, no SourceGuardian extension.

**WoodMart 7.5.1 (AbzarWP build) — DOES NOT BOOT.** Activating it produces a single fatal response for *every* request, front-end and admin alike:

```
PHP script '/wp/wp-content/themes/woodmart/abzarwp/abzarwp-v14.php' is protected by SourceGuardian
and requires a SourceGuardian loader 'ixed.8.3.ems' to be installed.
```

`functions.php:56` does `require_once plugin_dir_path(__FILE__)."abzarwp/abzarwp.php"`, and `abzarwp/` contains 8 SourceGuardian blobs (`abzarwp-v12/13/14.php`, `update-v12/13/14.php`, 2 loaders) whose `update-v14.php` fetches `https://www.sourceguardian.com/loaders/download.php`. The theme cannot be used on any host without that binary extension, and the encoded module cannot be audited. It is therefore **not a usable foundation as delivered**, and it is **not** the official XTemos package (Theme URI rewritten to the broken `https://woodmart.AbzarWP.Com.com/`; `inc/header-builder/` missing).

**VIRGOL 2.0.0 — BOOTS CLEAN.** 39,029 bytes rendered, `dir="rtl" lang="fa-IR"`, design-token stylesheet present, `body.wp-theme-virgol2.virgol-theme.virgol-rtl`, zero PHP notices/warnings/fatals in `debug.log`.

**ParsKala — not runtime-tested yet**: needs WooCommerce + its licence check + ionCube loader; deferred to Phase I with the licensing constraint documented (§5).

**Elementor / Pro — not runtime-tested yet**: activation requires WooCommerce-optional but WP 6.8+; deferred to Phase I.

## 5. Licensing findings derived from the packages themselves

- **No package ships a licence file.** Neither WoodMart, ParsKala, Elementor, Elementor Pro nor VIRGOL 2.0.0 contains `LICENSE`, `COPYING` or equivalent. Licensing must therefore be established from the vendor terms plus the user's purchase, not from the archives. (Elementor/Pro carry `License: GPLv3` in their plugin headers; WoodMart's header claims GPLv3 while being a ThemeForest item; VIRGOL 2.0.0's header is GPLv2+ and the code is the user's own.)
- **WoodMart as delivered is a third-party repack**, not the official item: altered header, injected `abzarwp` module, removed header-builder directory. Using a repack does not grant the XTemos licence the theme requires, and the injected updater is unverifiable. Directive §3 forbids bypassing protections — so the encoded `abzarwp` module will not be patched, loaded, or stripped to force the theme to run.
- **ParsKala ships an active licence-check file** (`RTL_License_634adbbc671cf2c4.php`) and ionCube-encrypted `functions.php`. Any attempt to neutralise either would violate §3. It may only be used as the purchased, licensed, unmodified product on a domain its licence covers.
- **Elementor + Pro are GPLv3 software**; the Template Library service stays proprietary. Pro is optional at runtime for this project (directive §10).

## 6. Gaps and blockers

| # | Gap | Impact | Action |
|---|---|---|---|
| G-1 | `woodmart-core` plugin absent (theme requires 1.0.43) | WoodMart cannot reach full functionality | needed; not fabricated |
| G-2 | WoodMart build is AbzarWP + SourceGuardian `abzarwp/` + altered header | theme unbootable and partially unauditable | official XTemos 7.5.1+ package required |
| G-3 | WooCommerce not supplied | both themes and all WooCommerce templates are inert | installed from wordpress.org (GPL) |
| G-4 | ParsKala depends on ionCube + licence server | cannot be modified or flattened into another theme | run unmodified, adapters only |
| G-5 | `/repos/shimmercode/virgooltheme` is still **public** and now contains proprietary/encoded packages | licence exposure | owner must flip visibility; agent's token gets `403` on the visibility API |

Nothing above is a reason to stop: VIRGOL 2.0.0 is a working, unencoded, GPL base that already implements the commerce feature set the target environment needs, and Elementor is fully usable. The architecture consequence is recorded in `docs/integration/ARCHITECTURE-DECISION.md`.
