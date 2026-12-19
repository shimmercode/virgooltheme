# BLOCKERS

Updated: 2026-12-19
Directive §17 protocol: identify the blocker, classify it, document it, continue all independent work, and never mark the blocked item complete.

---

## B-001 — The source projects named by the directive are not in the repository

**Class:** environmental / missing input
**Severity:** blocking for Phases 0–5 as literally specified

**Fact:** `shimmercode/virgooltheme` contains exactly one commit (`ddc5438`) and one file (`README.md`, 14 bytes). WoodMart 7.5.1, ParsKala 3.9.9, Elementor, Elementor Pro and the "existing incomplete VIRGOL theme with development history" are absent — not in the working tree, not in history (there is no history), not in any branch/tag/stash, and not in the owner's other public repositories.

**Evidence:** `docs/project/INITIAL-BASELINE.md` §2–§5.

**Mitigation applied:** Phase 0 deliverables were produced truthfully from the real state instead of inventing a source inventory. No subsystem was claimed to exist.

**What would unblock it:** upload the sources (or grant repository access) and re-run the audit.

---

## B-002 — WoodMart and ParsKala may not be redistributed inside VIRGOL

**Class:** licensing (not technical)
**Severity:** blocking for the product definition itself

**Fact:** WoodMart is an Envato/ThemeForest item (Regular $69 / Extended $3,999). Both licences prohibit redistributing the item as a theme or template with source files, and prohibit extracting components into another product (Regular cl. 8 & 10; Extended cl. 7, 8 & 10). ParsKala is sold on RTL-Theme under a one-domain licence with ionCube-protected licensing code; redistribution is prohibited and the directive itself forbids bypassing those protections.

**Consequence:** even if B-001 were resolved by supplying the files, the directive's core instruction ("consolidate the actual existing implementations … ship as `virgol-theme.zip` to customers") would produce a package that cannot legally be distributed. No engineering workaround exists; only written authorisation from the rights holders would change this.

**Mitigation applied:** the project proceeded on the directive's own fallback rule (§1.3): independent implementation of the same *functionality*, with the restriction documented and no claim of source integration.

**Decision required from the product owner:** either (a) confirm Path C (independent implementation) as the official plan, or (b) produce a signed OEM/reseller agreement plus ionCube-free ParsKala sources for Path D.

---

## B-003 — No PHP/MySQL/WP-CLI in the sandbox

**Class:** environmental
**Severity:** reduced verification, now largely mitigated

**Fact:** the OS has no `php`, no MySQL/MariaDB, no WP-CLI, no Composer, and no root to install them. Outbound network is limited to six hosts.

**Mitigation applied (working):** a real PHP 8.3.37 runtime via `@php-wasm/node`, plus WordPress 7.2 with the official SQLite drop-in. Real installs, real requests and real template rendering are executed (see `docs/qa/`). This covers lint, boot, routing, templates, settings, admin screen and RTL.

**Residual gap:** no browser, so no screenshots, no layout/visual inspection, no JS execution, no Lighthouse metrics — required by Phases 10, 12 and 15. This cannot be closed in this environment.

---

## B-004 — WooCommerce and Elementor cannot be installed here

**Class:** environmental (network allowlist)
**Severity:** blocks runtime testing of all commerce and widget code

**Fact:** installable builds are only served from `downloads.wordpress.org`, which is not allowlisted; GitHub release assets redirect to `release-assets.githubusercontent.com`, also not allowlisted. The GitHub source tags of both plugins contain neither `vendor/` nor compiled JS/CSS, so they cannot be activated even if downloaded.

**Mitigation applied:** every WooCommerce/Elementor call is confined to guarded modules; the no-WooCommerce and no-Elementor paths are runtime verified (theme boots, renders, no fatals, shop UI absent). Commerce code is statically verified (parse + namespace/path checks) and reviewed, but **not** runtime tested.

**What would unblock it:** add `downloads.wordpress.org` (and `wordpress.org`) to the allowlist, or provide the plugin ZIPs in the workspace.

---

## B-005 — Scale: the directive describes a multi-month product

**Class:** scope
**Severity:** release-timeline

**Fact:** the directive asks for 13 phases including 15 complete demo stores, 60+ Elementor widgets, wallet/mixed payment/OTP/SMS/shipping-label modules, a demo importer, a full browser QA matrix and a commercial release. A single session can deliver a verified foundation, not the finished catalogue.

**Mitigation applied:** the work was sequenced so that the delivered slice is coherent and honest (core + design system + builders + commerce layer + Elementor foundation + admin + packaging + tests), and the remainder is tracked in `docs/project/ROADMAP.md` with explicit statuses.

---

## Status summary

| ID | Blocker | Status |
|---|---|---|
| B-001 | Sources absent | **Open** (owner input required) |
| B-002 | Licence prohibits source reuse | **Open** (owner decision required) |
| B-003 | No native PHP/MySQL | **Mitigated** (PHP-WASM + SQLite); browser gap remains |
| B-004 | WooCommerce/Elementor not installable | **Open** (allowlist needed) |
| B-005 | Scope vs. session | **Partially mitigated** (roadmap) |
