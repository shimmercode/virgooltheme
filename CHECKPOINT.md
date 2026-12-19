# CHECKPOINT — milestone log

Recovery document. If the environment resets: `git log --oneline`, read this file, `CURRENT-STATUS.md`, `ROADMAP.md`, `BLOCKERS.md`, `DECISIONS.md`, then continue. Do not redo completed milestones.

---

## Milestone 0 — Foundation baseline (pre-blueprint)

- Commit `cf09832` — experimental VIRGOL 0.1.0 theme (39 PHP): options, admin, menus, RTL, POT, screenshot, build script.
- Commit `fe1d47a` — source-verification tooling, earlier audits, blocker rewrites.
- Changed subsystems: `virgol/` (0.1.0), `tools/`, `tests/harness/`, `docs/project/`.
- Tests: harness render + options/admin/RTL checks passed for the 0.1.0 theme.
- Known defects at the time: no real sources in the repo yet.
- Git: both commits preserved, never reset.

## Milestone 1 — Source intake (Phase 1–3 of the earlier directive)

- Commit `c429365` — `docs/project/SOURCE-INTAKE-REPORT.md`, `SOURCE-CHECKSUMS.txt`, `SOURCE-VERSION-MATRIX.md`, `SOURCE-DEPENDENCY-MAP.md`, `docs/integration/{SOURCE-INTEGRATION-MATRIX,ARCHITECTURE-DECISION}.md`, blocker table.
- Merge commit `9bfce01` — the five uploaded archives from `origin/main` (`c6b267d`, `e4ee6f7`, `4dbc09e`, `e2625cf`).
- Tests executed: `unzip -t` on all five archives (all OK); SHA256 of each; extraction; header/encoding scans.
- Runtime evidence: WoodMart 7.5.1 (AbzarWP) **cannot render any page** — SourceGuardian `ixed.8.3.*` required; VIRGOL 2.0.0 renders 39,029 B with 0 notices; Elementor + Pro activate (156 widget types).
- Known defects: WoodMart build unusable as delivered; `woodmart-core` absent; repository still public.

## Milestone 2 — VIRGOL Core plugin (Phase 19 of the earlier directive)

- Commit `6fc73b3` — `virgol-core/` (71 PHP) lifted verbatim from VIRGOL 2.0.0 `app/` + `modules/`; bootstrap with theme-ownership detection and `init`-stage boot.
- Tests executed: activation under the VIRGOL theme (inert, 0 errors) and under a stock theme (17 modules registered, VIRGOL admin menu, 0 errors).
- Defects fixed on the way: early-translation notices (boot moved to `init`), constant collisions (ownership by file inspection, not constants).
- Known defects: module behaviour unverified (no WooCommerce).

## Milestone 3 — VIRGOL becomes independent (Phases 09–10 of the 40-phase blueprint)

- Commit `6de1ded`.
- Changed subsystems:
  - `virgol/` → VIRGOL 2.0.0 installed as the **independent theme** (198 files, 136 PHP, `app/`, `modules/`, `builder/`, `slider/`, `integrations/`, `templates/`, `woocommerce/`, `languages/`).
  - `archive/virgol-0.1.0/` → the old foundation preserved by `git mv` (nothing deleted).
  - `virgol/inc/Compat/WooStubs.php` + `virgol/functions.php` → guarded WooCommerce shims.
  - `docs/architecture/ARCHITECTURE-DECISIONS.md` → ADR-0002 supersedes ADR-0001.
- Tests executed and passed: theme activates with no parent; `/` 45,533 B, `/?s=test` 44,211 B, `/nonexistent-xyz` 43,984 B, all with 0 errors; 19 modules; 4 Elementor widgets of 156 types; plugin inert.
- Defect found and fixed: fatal `Call to undefined function VIRGOL_Child\Design\is_shop()` on a WooCommerce-less site — audit found ~100 unqualified WC calls across 28 namespaced files; shims neutralise the predicate/getter paths.
- Known defects: `WC()` call sites unexercised; harness markers stale; no browser screenshots yet.

---

## Next milestone (planned)

**Milestone 4 — WooCommerce-dependent verification + WoodMart capability porting.**
Blocked on WooCommerce and the official WoodMart package (`BLOCKERS.md` G-2/G-3). Unblocked parts that can proceed now: module matrix and technical-debt audit (Phase 06), Elementor control completeness audit (Phase 07/32), design-token browser verification, demo asset preparation.

## Milestone 5 — Commerce compatibility + first commercial widget (Phases 02/04/17)

- Commit: this milestone.
- Changed subsystems:
  - `virgol/inc/Compat/WooStubs.php` (new, 21 guarded shims) + `functions.php` wiring — the theme no longer fatals without WooCommerce.
  - `virgol/inc/Design/FrontendAssets.php` — `virgol-woo` handle registered unconditionally, enqueued only on Woo surfaces.
  - `virgol/inc/Shop/ArchiveLayout.php` — dependency resolved via `wp_style_is(...,'registered')` with chrome fallback.
  - `virgol/integrations/Widgets/ProductsGrid.php` — rebuilt: 21 controls (content + per-device layout + style), scoped media queries, clamped integers, sanitised settings.
  - `virgol/assets/css/virgol-woo.css` — `--vgl-cols` grid contract + shadow presets.
  - `tests/probes/{lint,theme_probe,db_switch,core_probe,elementor_probe,virgol_theme_probe}.php`, `tests/regression.sh` (now 8 checks including a PHP syntax gate).
- Tests executed and passed:
  - `bash tests/regression.sh` → **8 passed, 0 failed** (syntax 137 files, independence, identity, 19 modules, 4 widgets, render, no notices, no fatals).
  - Shim shadowing test with a WC-like fixture → theme uses the fixture's API (no shadowing).
  - Controls: ProductsGrid **21/21 registered** (listed or in controls stack).
  - Package install from a clean extraction → renders, 0 errors.
- Defects found and fixed: fatal `is_shop()` on a WooCommerce-less site; dangling `virgol-woo` style dependency; two Elementor 4.4.3 API failures (`add_responsive_control` corrupts the stack, `add_group_control` does not register) worked around with explicit controls.
- Known defects: `WC()` call sites (22) unexercised; widgets 2–4 still thin; no functional module tests; no browser verification.

## Milestone 6 — Widget ecosystem parity (Phase 32, first slice)

- Commit: this milestone.
- Changed: `CategoryTiles.php` (+style, +per-device columns wired into render), `MotionSlider.php` (+frame style), `BuilderTemplate.php` (+wrapper style), `virgol-chrome.css` (shared `--vgl-cols` grid contract + element-level shadow presets), `virgol-woo.css` (duplicate contract removed).
- Verified: controls registered — ProductsGrid 21/21, CategoryTiles 10/10, MotionSlider 5/5, BuilderTemplate 4/4. Regression gate 8/8.
- Not verified: editor preview, frontend visual output, RTL widget rendering (no browser).
