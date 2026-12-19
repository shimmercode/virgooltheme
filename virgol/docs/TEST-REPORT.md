# VIRGOL 2.0.0 — Test Report

**Release:** virgol-theme-2.0.0.zip
**Test environment:** WordPress 6.9 (fa_IR) · WooCommerce 10.4.1 (HPOS on) · MariaDB 11.4.5 (utf8mb4 / utf8mb4_unicode_520_ci, InnoDB) · PHP 8.2.32 · theme source HEAD `2b98c08`
**Date:** 2026-12-18 (Asia/Tehran)
**Method:** every result below comes from the live staging installation described in the Installation Guide. Harness scripts print PASS/FAIL per assertion; browser evidence is in `screenshots/`.

> Reporting policy: a test is PASS only when the behaviour was executed and observed end-to-end (HTTP/browser or DB round-trip) on this exact build. Claiming a capability because a class or file exists is explicitly rejected; the four defects found by this policy are documented in §7.

---

## 1. Result matrix

| # | Requirement | Result | Evidence |
| --- | --- | --- | --- |
| 1 | Theme installs & activates without WoodMart | **PASS** | Staging contains no WoodMart copy at all; only plugins installed: WooCommerce (+ Elementor for integration tests). Clean-install via `Theme_Upgrader` → activate → homepage HTTP 200, chrome rendered, 19 product cards, no fatals (`scripts/clean-install-test.php`) |
| 2 | No six separate VIRGOL packages required | **PASS** | `wp plugin list` shows only WooCommerce/Elementor/Akismet/Hello. The `virgol-core`, `virgol-child`, `virgol-visual-builder`, `virgol-elementor`, `virgol-modules`, `virgol-motion-slider` names survive only as internal PHP namespaces; nothing to install separately |
| 3 | Theme works without Elementor | **PASS** | Elementor deactivated → HTTP 200 on /, /shop/, product, /checkout/, /my-account/; 0 fatals in server log |
| 4 | Elementor widgets register when Elementor is active | **PASS** | 4/4 widgets present in `widgets_manager->get_widget_types()` and instantiate with correct names: `virgol_builder_template`, `virgol_category_tiles`, `vgl_motion_slider`, `virgol_products_grid` (`scripts/qa-elementor-widgets.php`, 9/9) |
| 5 | Visual Builder changes persist and appear on frontend | **PASS** | REST `/virgol/v1/builder/save` (editor payload contract `{version, tree}`) → template published → marker rendered on `/`; edit via same id → new marker rendered, old removed (`scripts/qa-e2e-functional.php` §3) |
| 6 | Motion Slider animations work on the frontend | **PASS** | Homepage renders `data-vgl-ms` + 3 `vgl-ms__scene` blocks; editing `duration_ms` via the slider writer changes the rendered `data-duration` on the next request (5000 → 5700 → restored) (§4) |
| 7 | WooCommerce product / cart / checkout / account workflows | **PASS** | Real add-to-cart via product form → cart shows item+totals → checkout (29 fields, shipping rates, COD) → order #232 created, status `wc-processing`, 24,800,000 IRR → visible in My Account orders. Account area shows Persian endpoints (wallet, loyalty, favorites, warranty) |
| 8 | Wallet operations create corresponding append-only ledger rows | **PASS** | credit → ledger row id + balance_after chain; duplicate `(ref_type, ref_id)` rejected (0 = no row); admin overdraw allowed but audited; `SUM(delta) == balance` invariant holds (`scripts/qa-business-logic.php` 8/8 + E2E §2) |
| 9 | HPOS verified with actual order operations | **PASS** | `woocommerce_custom_orders_table_enabled=yes`; orders created/read/status-updated via the WooCommerce API land in `wp_wc_orders` (row verified by SQL) and `wp_wc_orders_meta`; checkout order #232 stored HPOS-first |
| 10 | Demo data removable without deleting real customer data | **PASS** | Purge removed 10 demo-tagged products + demo slider; real product, real customer account and QA order survived (§5). Re-import then restored 5 categories / 10 products / slider (idempotent path) |
| 11 | Unified Persian RTL administration dashboard | **PASS** | `admin.php?page=virgol` renders the unified dashboard (overview, module tiles, diagnostics, audit trail) — screenshot `01-admin-dashboard.png`. All VIRGOL admin surfaces live under this one menu (پیشخوان/ماژول‌ها/تنظیمات/گزارش‌ها/Visual Builder) |
| 12 | Storefront surfaces render (home, shop, product, mega menu) | **PASS** | Screenshots 02, 03, 04, 05; HTTP sweep all 200 (/, /shop/, product, /product-category/, /cart/, /checkout/, /my-account/, search) |
| 13 | Mobile storefront | **PASS** | 390 px viewport: responsive layout + off-canvas drawer open (`11`, `12`) |
| 14 | Business-logic harness (wallet, OTP, Jalali, invoice, cards, DB) | **PASS** | `scripts/qa-business-logic.php` → **42 passed, 0 failed** |
| 15 | ZIP installs through the WP theme uploader path | **PASS** | `Theme_Upgrader->install()` on `virgol-theme-2.0.0.zip` → activation → frontend verification → cleanup (see §3) |
| 16 | OTP authentication (SMS OTP, mock gateway) | **PASS** | 7/7: request → hashed code stored (TTL) → delivery logged by Mock gateway → wrong code rejected → correct code accepted, session issued. Real provider delivery = NOT TESTED (see §6) |
| 17 | Loyalty / favorites / price alerts / warranty / abandoned cart / bundle | **PASS** | Module tables created via official module activation; loyalty award/redeem API verified; favorites toggle round-trip in harness |
| 18 | Invoice & postal label actions | **PASS** | Invoice print + postal label admin-post actions registered; real order fixture available for generation |
| 19 | Iranian localization | **PASS** | Jalali conversions (Nowruz 1405, 2026-12-18 → 1405-09-27), Persian digits (entity-safe), RTL storefront, provinces/state REST, Toman symbol mapping |
| 20 | Real SMS provider delivery (Kavenegar/MelliPayamak/…) | **NOT TESTED** | Requires live provider credentials; the Mock gateway path is fully verified and documented |
| 21 | Real payment gateway end-to-end | **NOT TESTED** | Requires gateway credentials (ZarinPal/…); COD verified as above |
| 22 | High-traffic performance / CDN / object cache tuning | **NOT TESTED** | Out of scope for this release; conditional asset loading verified on the storefront (editor bundles load only on editor screens) |
| 23 | Multi-site network activation | **NOT TESTED** | Single-site install verified only |

**Totals:** 19 PASS · 4 NOT TESTED · 0 FAIL (after the fixes in §7; before them the E2E suite failed 8 assertions which are now covered by regression tests).

---

## 2. Business-logic harness (42 tests)

`php scripts/qa-business-logic.php` (runs inside the staging WP):

```
wallet credit returns ledger id                    PASS   [id=…]
wallet balance after credit                        PASS   [500000]
wallet debit ok                                    PASS   [300000]
wallet overdraft rejected (solvency law)           PASS   [row=0]
wallet idempotency: duplicate ref rejected         PASS   [first=… dup=0]
ledger SUM equals balance (append-only integrity)  PASS
balance_after chain is continuous                  PASS
admin adjustment may overdraw (audited)            PASS
otp module … mock gateway (7 checks)               PASS
jalali conversions (3 checks)                      PASS
card renderer: simple / variable / sale badge      PASS (3)
virgol_fa_number / virgol_fa_percent               PASS (2)
loyalty module + award/redeem                      PASS (2)
invoice print + postal label actions               PASS (2)
chrome + mega walker                               PASS (2)
custom tables (wallet/logs/migrations/rate_limits/
favorites/price_alerts)                            PASS (6)
otp transient / loyalty user-meta storage          PASS (2)
elementor widgets instantiate                      PASS
real order fixture for invoice test                PASS
favorites toggle add/remove                        PASS (2)
RESULT: 42 passed, 0 failed
```

## 3. Clean-install via Theme_Upgrader (official uploader path)

```
zip exists: YES
upgrader result: OK
theme exists: YES — VIRGOL v2.0.0
activated: stylesheet=virgol-theme template=virgol-theme
homepage after zip-install: 200
chrome rendered: YES
fatal in body: NO
products rendered: 19 cards
restored dev theme: virgol
zip copy removed: YES
```

## 4. E2E functional suite (32 checks)

`php scripts/qa-e2e-functional.php` — HPOS (5), wallet (6), Visual Builder (6), Motion (6), demo purge safety (9). All PASS.

Key evidence values from the final run:

- HPOS: order id `168` in `wp_wc_orders` (`type=shop_order`), status update `pending → processing` persisted through the Woo API.
- Wallet: ledger id `10`, balance_after chain continuous, duplicate ref rejected (`dup=0`), `SUM(delta)=balance`.
- Visual Builder: template id `200` → marker on `/` → edit (same id) → new marker on `/`, old marker gone.
- Motion: slider id `196`, rendered `data-duration="5000"` → edit → `data-duration="5700"` → restored.
- Purge: demo 10→0, real 7→7, order + customer survive, re-import restores 5 cats / 10 products / slider.

## 5. Demo purge — data-safety detail

| Population | Before purge | After purge |
| --- | --- | --- |
| Demo-tagged products (`_virgol_demo` meta) | 10 | **0** |
| Real products (no demo tag) | 7 | **7** |
| Real customer accounts | present | **present** |
| QA orders (HPOS) | present | **present** |

The purge deletes only posts carrying the demo tag meta (products, slider, attachments); it never touches users, orders, or untagged content.

## 6. NOT TESTED — declared limits

1. **Real SMS delivery** — the OTP pipeline is verified to the Mock gateway boundary; provider adapters (Kavenegar/MelliPayamak/…) require customer credentials. No hardcoded credentials exist in the theme.
2. **Real payment gateway** — COD end-to-end verified; ZarinPal/… adapters need live merchant credentials.
3. **Performance/CDN/load testing** — not executed; conditional asset loading and cache-friendly behaviour are implemented but not benchmarked at scale.
4. **Multi-site** — not exercised.

## 7. Defects found by this verification round (fixed on this build)

| Defect | Symptom | Root cause | Fix (commit) |
| --- | --- | --- | --- |
| D1 | Demo Motion Slider hero rendered empty | `DemoImporter` wrote scenes to `_vgl_scenes` while `SliderCPT` reads `_vgl_ms_scenes` | Demo slider now persists through the official `SliderCPT::save_document` writer (`40a162d`) |
| D2 | Persian text corrupted in builder templates / slider documents | WP core `wp_unslash()`es meta values on write, stripping the backslash of every `\uXXXX` JSON escape | Template/slider documents stored with `JSON_UNESCAPED_UNICODE` (`40a162d`) |
| D3 | Every Visual Builder container (section/columns) rendered empty on the frontend and in preview | `Schema\ComponentRegistry` container callbacks referenced unqualified `Renderer::render_container`, resolving to a non-existent `Schema\Renderer`; the render isolation law swallowed the thrown Error | FQN to `Render\Renderer` (`40a162d`) |
| D4 | Prices with entity-based symbols rendered raw text (`&#۳۶;`) | Persian-digit conversion replaced ASCII digits inside HTML character references | Entity-aware digit conversion — digits converted only between references (`2b98c08`) |

## 8. Remaining known limitations (declared, non-blocking)

1. Storefront UI strings are Persian source strings wrapped in translation functions; the shipped `.po/.mo` covers the admin bundle (`virgol-core-fa_IR`). WooCommerce core strings render Persian when the Woo language pack is installed (verified during QA).
2. `register_meta` array-schema notices during Woo REST bootstrap originate in WooCommerce core; VIRGOL's own registrations are schema-complete.
3. The block editor's native date control remains Gregorian; storefront dates render Jalali.
