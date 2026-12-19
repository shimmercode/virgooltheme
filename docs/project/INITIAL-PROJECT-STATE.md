# INITIAL PROJECT STATE

> Phase 01 deliverable. The baseline a continuation must start from, written after the independent-theme pivot (ADR-0002).

## State at the start of the 40-phase mission

- HEAD: `6de1ded` — "VIRGOL becomes independent — VIRGOL 2.0.0 adopted as theme foundation".
- Branch: `arena/72f399f0-virgoltheme` (from `ddc5438`), pushed to `origin`.
- Product theme: `virgol/` — 198 files, 136 PHP, unencoded, GPLv2+, boots on WP 7.2 / PHP 8.3.
- Module layer: `health virgol-core/` (71 PHP) — 17 modules register under a foreign theme, inert under `virgol/`.
- Prior foundation: `archive/virgol-0.1.0/` (57 files), preserved, not loaded.
- Sources: five archives at repo root, intact and checksummed (`docs/source/`).
- Test environment: `/tmp/wp` WP 7.2 + SQLite + Elementor 4.4.3 + Pro 4.4.3, no WooCommerce.

## What already works (verified, not assumed)

| Capability | Evidence |
|---|---|
| Independent theme activation, no parent | `parent required: no — independent` |
| Front-end rendering (home, search, 404) | 45,533 / 44,211 / 43,984 B, 0 PHP errors |
| Module registry | 19 modules registered at runtime |
| Elementor integration | 4 VIRGOL widgets among 156 registered types |
| Plugin/theme coexistence without duplicate classes | 0 errors with both active |
| Graceful degradation without WooCommerce | fatals eliminated by guarded shims |

## What does not work yet

1. **No WooCommerce-dependent verification.** Shop archive, product page, cart, checkout, coupons, orders, refunds, wallet-at-checkout — all unproven, because WooCommerce cannot be installed in this sandbox.
2. **No WoodMart-derived integration.** ADR-0002 makes WoodMart a source library; none of its subsystems has been ported yet, and the supplied build cannot boot.
3. **No browser/visual verification.** No browser binaries and no CDN access, so no screenshots, no responsive-width checks, no visual defect list.
4. **No demo library.** Zero of the 15 demos exist; `virgol/demo/` holds code, not verified demo content.
5. **Admin experience unverified in a browser.** VIRGOL menu registers; screens were not visually inspected.
6. **Design system unverified.** Tokens are emitted; whether every component honours them is unknown.

## Rules a continuation must keep

- Preserve `cf09832`, `fe1d47a`, `c429365`, `6fc73b3`, `6de1ded`; no reset, no history rewrite.
- Never bypass ionCube, SourceGuardian or licence checks (`DECISIONS.md` D-01, D-03, D-04).
- Never report a capability as verified when it needed WooCommerce, WoodMart or a browser and those were unavailable.
- Do not reintroduce a WoodMart parent dependency; VIRGOL is independent (ADR-0002).
- Keep one canonical implementation per subsystem; `virgol-core` is the module layer, `virgol/` is the product.
