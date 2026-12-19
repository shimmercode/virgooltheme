# VIRGOL — Persistent Development Checkpoint

**Last updated:** 2026-12-18T20:02+03:30 (Asia/Tehran)
**Release artifact:** `virgol-theme.zip` v2.0.0 — SHA-256 `e3bd81f9951fcbdd981027f449ec5c92e7b40549e25b91a2b28fd8a04592694b`
**Theme git HEAD:** `8e9525e` (see `git log` in `/home/z/my-project/virgol-theme`)
**Authoritative directive:** MASTER PRODUCT DEVELOPMENT DIRECTIVE — unified single-theme architecture (supersedes the six-package plan of the earlier MASTER COMMAND).

## Environment (recreate after recycling)

| Piece | Path / value |
| --- | --- |
| Theme source (dev) | `/home/z/my-project/virgol-theme/` (git repo) |
| WordPress staging | `/home/z/staging/wordpress/` (WP 6.9 fa_IR) |
| MariaDB | running on 127.0.0.1:3307, DB `virgol_wp`, user root, empty password |
| PHP binary | `/home/z/phpenv/8.2/bin/php` (8.2.32; also `/home/z/php/php8.{3,4}-bin/php`) |
| WP server | `php -S 127.0.0.1:8090 -t /home/z/staging/wordpress /home/z/staging/router.php` (was pid 6971) |
| Theme in WP | symlink `wp-content/themes/virgol -> /home/z/my-project/virgol-theme` (active) |
| Legacy packages | deactivated (virgol-* plugins remain installed but off) |
| Admin login | user `virgol_admin`, password `virgol-qa-2026` |
| Browser | `agent-browser` CLI (screenshot/snapshot/click) |
| QA scripts | `scripts/switch-theme.php`, `scripts/qa-business-logic.php` (42 tests), `scripts/clean-install-test.php` |
| Release output | `/home/z/my-project/download/VIRGOL-Release-2.0.0/` |

## Phase ledger (20-phase plan of the unified directive)

| Phase | Status | Evidence |
| --- | --- | --- |
| 1 Repository & source audit | DONE | 145 files ported from 6 packages; fonts/OFL preserved; canonical history intact |
| 2 Unified theme architecture | DONE | single bootstrap (`functions.php`), version continuity, PSR-4 autoloaders, `virgol()` API |
| 3 Theme foundation | DONE | boots clean (HTTP 200, 0 fatals) on real WP; installer + templates |
| 4 Design system | DONE | tokens (colors/typography/spacing/radius/shadows) + components CSS + Persian fonts |
| 5 Header/Footer/MegaMenu | DONE | chrome engine renders all surfaces; auto mega menu; mobile drawer |
| 6 WooCommerce foundation | DONE | theme-owned `virgol-woo.css`; archive layout service; card override |
| 7 Product experience | DONE | cards (simple/variable/sale badges), single product gallery|summary, quick actions |
| 8 Shop & search | DONE | AJAX filter REST + UI, live search REST, toolbar, pagination |
| 9 Cart/Checkout/Account | DONE | real add-to-cart → checkout verified in browser; two-column grid; account area |
| 10 Visual Builder | DONE | canvas + library + inspector + undo/redo + REST save verified live |
| 11 Motion Engine | DONE | scene/keyframe editor live; engine renders homepage hero |
| 12 Elementor | DONE | 4 widgets instantiate; soft dependency (theme works without) |
| 13 Iranian localization | DONE | RTL, Jalali (verified conversions), Persian digits, provinces REST, OTP flow (7/7) |
| 14 Invoice & shipping | DONE | invoice/postal admin-post routes registered; tracking page + REST |
| 15 Wallet & loyalty | DONE | append-only ledger 8/8 (solvency + idempotency added); loyalty award/tier API |
| 16 Customer experience | DONE | favorites toggle round-trip, price alerts table, wishlist UI, bundle engine |
| 17 Unified admin | DONE | Persian RTL dashboard (hero/stats/tiles/diagnostics/audit) |
| 18 Demo & templates | DONE | idempotent importer verified (10 products/5 cats/slider/purge) |
| 19 Integration & QA | DONE | 42/42 harness, HTTP sweep, browser verification ×11, mobile 390px, defect fixes (10) |
| 20 Release & delivery | DONE | ZIP + SHA-256 + Theme_Upgrader clean-install PASS + docs + 12 screenshots |

## Known remaining items (declared, non-blocking)

1. Real SMS provider delivery requires customer credentials (Mock Gateway path documented).
2. End-to-end purchase with a REAL payment gateway (needs gateway credentials; COD verified).
3. `register_meta` array-schema notices originate in WooCommerce core (VIRGOL metas are schema-complete).
4. `wp_delete_user` segfault is environmental (WooCommerce deleted_user handler + this PHP build).
5. Persian .po/.mo for storefront strings ships for core admin (`virgol-core-fa_IR`); storefront UI strings are Persian source strings wrapped in translation functions.

## Recovery instructions

1. Boot MariaDB + PHP server (see Environment table), symlink theme, run `scripts/switch-theme.php`.
2. Run `scripts/qa-business-logic.php` — expect `42 passed, 0 failed`.
3. Homepage `http://127.0.0.1:8090/` must render chrome + hero + cards.
