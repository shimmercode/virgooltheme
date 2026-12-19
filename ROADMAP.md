# ROADMAP

Rewritten 2026-12-19 after ADR-0002 (VIRGOL is independent; WoodMart/ParsKala are source libraries only).
Statuses: **done** · **in progress** · **blocked** · **not started**.

## Milestones

| M | Scope | Status | Evidence |
|---|---|---|---|
| M0 | Baseline: prior theme, tooling, harness | done | commits `cf09832`, `fe1d47a` |
| M1 | Source intake + licensing baseline | done | `docs/project/`, `docs/source/` |
| M2 | VIRGOL Core extracted to a plugin; boot-order + ownership fixes | done | `6fc73b3` |
| M3 | Independent theme pivot (VIRGOL 2.0.0 as foundation) | done | `6de1ded` |
| M4 | Phase 01–03 deliverables, regression gate, installable package | done | `a455cb0`, `2dcc7fd` |
| M5 | WooCommerce compatibility audit + first commercial widget upgrade | **in progress** | `docs/audit/WOOCOMPAT-AUDIT.md`, `docs/audit/WIDGET-AUDIT.md` |
| M6 | Theme Options & settings framework (real effects, import/export) | not started | – |
| M7 | Design tokens → component-level styling with visual proof | blocked (needs browser for visual proof; CSS-level work can start) | – |
| M8 | Header / Footer / Mega Menu builders | not started (source exists in `builder/`) | – |
| M9 | Commerce surfaces: cards, archive, AJAX filters, product page, swatches | blocked (needs WooCommerce) | – |
| M10 | Quick view, cart drawer, wishlist/compare/recently viewed | blocked (needs WooCommerce) | – |
| M11 | Elementor ecosystem: remaining 3 widgets brought to ProductsGrid standard; Theme Builder | in progress | `docs/audit/WIDGET-AUDIT.md` |
| M12 | Demo library: 15 distinct demos | blocked (needs WooCommerce + browser for inspection) | – |
| M13 | Admin control centre consolidation | not started | – |
| M14 | QA: journeys, responsive widths, screenshots | blocked (G-6 browser, G-7/G-9 WooCommerce) | – |
| M15 | Release: package, docs, changelog, checksums | partially (package builds; contents incomplete) | `dist/virgol-theme.zip` |

## Next executable tasks (ordered, unblocked)

1. **Elementor widgets 2–4** — bring `CategoryTiles`, `MotionSlider`, `BuilderTemplate` to the ProductsGrid control standard (Content + Style + per-device layout), using the same verification method (controls present in `get_controls()` or the controls stack).
2. **Settings framework audit → implementation** — map `SettingsStore`/`SettingsSchema`/`SettingsPage` to real option writes and prove persistence with a round-trip test (save → read → frontend effect).
3. **Token → component coverage** — verify which of `assets/css/*.css` actually consume the design tokens; add missing consumers; assert via CSS parse that no hard-coded colour escapes the token layer.
4. **Module dependency enforcement** — make `dependencies()` meaningful (one real dependency) and test registration order + toggle behaviour via the `virgol_active_modules` option.
5. **Admin screen smoke tests** — load each VIRGOL admin page with a simulated admin user, assert no fatals/notices and that capability checks gate access.
6. **Demo scaffolding** — build the demo manifest + importer contract (no imagery yet) so M12 can proceed the moment WooCommerce is available.

## Blocked work and its unblock condition

| Blocked | Unblocked by |
|---|---|
| Any WooCommerce surface and all commerce modules | WooCommerce install (G-7/G-9): needs a host reachable from this sandbox or an uploaded copy |
| Browser/visual/responsive verification, screenshots | Playwright browser binaries (G-6) |
| WoodMart capability porting | official XTemos package + `woodmart-core` (G-1/G-2); the supplied build cannot boot |
| ParsKala parity details | licence + ionCube; readable surfaces only (G-4) |

## Definition of done per subsystem (unchanged)

Audited → Designed → Implemented → Integrated → Runtime Tested → Browser Verified → Accepted. Nothing is "Accepted" without runtime evidence; nothing is "Browser Verified" without a screenshot.
