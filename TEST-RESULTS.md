# TEST RESULTS

Environment: WordPress 7.2 · PHP 8.3.37 (php-wasm) · SQLite · Elementor 4.4.3 + Pro 4.4.3 · **WooCommerce absent** · no browser binaries.
Gate: `bash tests/regression.sh` (copies `tests/probes/*.php` into the harness and runs real requests).

## Latest run — 2026-12-19, commit `HEAD` after the widget/compat work

| # | Check | Result | Evidence |
|---|---|---|---|
| 0 | PHP syntax (137 files, `token_get_all` + `TOKEN_PARSE`) | **PASS** | 0 parse errors |
| 1 | No parent theme declared | **PASS** | `style.css` has no `Template:` line — ADR-0002 holds |
| 1 | Product identity is VIRGOL | **PASS** | header `Theme Name: VIRGOL`, version 2.0.0 |
| 2 | Modules registered | **PASS** | 19 registrations (17 `ModuleInterface` + Core entries) |
| 2 | VIRGOL Elementor widgets registered | **PASS** | 4 of 156 widget types |
| 3 | Home renders non-empty | **PASS** | 45,983 B |
| 3 | No PHP notices/warnings on home | **PASS** | harness `errors: []` |
| 3 | No fatal/parse errors in `debug.log` | **PASS** | log clean |

**Result: 8 passed, 0 failed.**

## Additional runs this session (not yet in the gate)

| Test | Method | Result |
|---|---|---|
| WooCommerce-less rendering | render `/`, `/?s=test`, `/nonexistent-xyz` | 45,533 / 44,211 / 43,984 B, 0 errors |
| Shim shadowing (simulated WC layer via mu-plugin) | `is_shop()` → fixture `true`, `wc_get_product()` → `'WC_SIM_PRODUCT'` | **PASS** — the theme used the fixture's API, proving the guarded shims never override WooCommerce |
| Render with WC-sim active | render `/` | 45,983 B, 0 errors after the `virgol-woo` fix |
| Elementor widget control surface | `get_controls()` + `Controls_Manager::get_control_from_stack()` | ProductsGrid **21/21**, CategoryTiles **10/10**, MotionSlider **5/5**, BuilderTemplate **4/4** controls registered |
| Widget standalone render | instantiate + call `render()` | **THROWS inside Elementor core** (`Controls_Stack::sanitize_settings(): null given`) — probe artifact, no element settings; not a widget defect, and **not** counted as a pass |
| Installable package | rebuild + extract to fresh theme dir + activate | 271 files, home 45,577 B, 0 errors |

## Explicitly NOT tested (and why)

| Area | Why | Blocker |
|---|---|---|
| Shop/archive/product/cart/checkout flows | WooCommerce cannot be installed: `wordpress.org` blocked, and the GitHub release asset redirects to a blocked host | G-7/G-9 |
| Any module with real data (wallet, OTP, loyalty, coupons, tracking) | same | G-7 |
| Elementor editor preview, save, frontend render from edited template | needs a browser | G-6 |
| Visual/responsive verification at 320–1920 px | no browser binaries, CDN blocked | G-6 |
| WoodMart-derived work | supplied build cannot boot (SourceGuardian) | G-2 |
| ParsKala integration | ionCube + licence check; out of scope by design | G-4 |

## Test discipline

- Skipped tests exit **3**, never 0. `tests/regression.sh` refuses to pretend to pass when the WordPress tree or `@php-wasm` modules are missing.
- Every "PASS" above is backed by a PHP runtime observation, not by static inspection.
- No test was weakened to obtain green results; the two Elementor findings (responsive/group controls) were documented as limitations and the implementation was changed to work around them, not the checks.

## Gate after Milestone 15 — 20 checks, 0 failed

| # | Check | Evidence |
|---|-------|----------|
| 0 | PHP syntax | `token_get_all(TOKEN_PARSE)` over 137 files, 0 errors |
| 1 | Identity / independence | no parent template, VIRGOL 2.0.0 |
| 2 | Registration | 19 modules, 4 VIRGOL Elementor widgets |
| 3 | Rendering | home non-empty, 0 notices, 0 fatals |
| 4 | Settings / modules / capability | round-trip, clamping, invalid-input rejection, toggle persistence, admin allowed, subscriber denied |
| 5 | Admin screens | dashboard/modules/settings/logs render (24827/16518/60048/2488 B), subscriber refused |
| 6 | Design system effect | changing `design.color_primary` changes the emitted `--vgl-*` block and the rendered document; probe value removed afterwards |
| 7 | Module gating | `[wallet]` → wallet only; `[]` → no module routes; option absent → 37 VIRGOL routes |

**Still not tested (no capability in this environment):** WooCommerce-present
behaviour, browser rendering, editor-side previews, responsive breakpoints, RTL
visual comparison. See the "not tested" table above.
| 8 | Header settings effect | `GET /` shows the probe announcement text, `virgol-chrome--sticky`, no search form with search disabled, no announcement bar when disabled, `<footer class="vgl-footer">` present |
| 9 | Core ownership | theme-only, coexistence (no duplicate routes/cron, options identical), resolution action, theme update, clean install |
| 10 | Header Builder | admin screen + subscriber refusal, POST sanitisation (unknown component/condition dropped, invalid colour rejected, clamping), front-page layout render (`data-header`, `--vgl-hb-bg`, mobile mode, no search), built-in fallback |
| 11 | Footer Builder | admin screen, newsletter hook fired, layout render (`data-footer`, bg/padding/columns, tel/mailto/social/form/copyright), data-driven column removal, built-in fallback |
| 12 | Product card engine | unit contract with a stub product: elements, `-20%` chip, flags, overlay/list layouts, compare gate, null/empty stability, quick-view REST route + 501 without WooCommerce |
| 13 | Mega menu | 19 assertions: field sanitisation, panel markup, `data-cols`, ARIA attributes, depth-3 nesting, icons/badges, no fabricated featured/banner slots, no `javascript:` URLs |
| 14 | Token coverage ratchet | per-file raw-literal baseline held, token references not reduced, components consume their tokens, every referenced token has a fallback (15 missing definitions found and added) |
| 15 | Demo library | manifest validation (invalid colour/missing menu rejected), import of design + header + footer + menu + pages, WooCommerce content reported as skipped, re-import creates no duplicates |
