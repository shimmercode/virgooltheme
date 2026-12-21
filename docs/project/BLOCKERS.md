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

## B-002 — Source reuse is permitted internally, but four restrictions remain

**Class:** licensing (revised 2026-12-19 after the internal-use directive)
**Severity:** shapes the architecture; no longer a prohibition on reuse

**Reassessment:** with the product restricted to the owner's own sites and never sold or published, the *redistribution* prohibitions in `LICENSE-AND-DISTRIBUTION-AUDIT.md` stop applying. WoodMart's cl. 6 expressly allows modification and derivative works, and the "End Product" for a theme is the website itself. ParsKala permits internal modification of the open portion of its code. Elementor and Elementor Pro are GPLv3.

What still binds (see `docs/project/LICENSING-INTERNAL-USE.md`):

1. **One site per licence.** WoodMart Regular = 1 production site (+1 staging domain of that site); ParsKala = 1 domain. Each additional site needs its own purchase. A purchase-count obligation code cannot satisfy.
2. **No publication.** Publishing the integrated build — including pushing proprietary code to a **public** Git repo — is redistribution.
3. **Component-extraction nuance (WoodMart cl. 10).** The safe architecture is VIRGOL as a **derivative of the licensed WoodMart base** (WoodMart's `inc/`, `woocommerce/` overrides and update path intact, VIRGOL layered on top), rather than a from-scratch theme with WoodMart parts pasted in.
4. **Protection mechanisms and vendor gating.** ionCube sections stay untouched; WoodMart's purchase code must be activated for updates/translations/image optimisation; ParsKala does not support HPOS, so HPOS must stay off or its logic must be rewritten.

**Mitigation:** architecture decision recorded in `LICENSING-INTERNAL-USE.md` §6; licence counts tracked in `SOURCE-INTAKE.md` §5.

**Decision required from the owner:** how many sites VIRGOL will serve (drives licence purchases), and confirmation of the WoodMart-derived base architecture.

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

## B-006 — The repository is public; integrated code cannot be stored here

**Class:** licensing / repository configuration
**Severity:** blocks committing the integrated build

**Fact:** `shimmercode/virgooltheme` is public. Once WoodMart and ParsKala code are integrated, committing them here equals publication of licensed proprietary source — prohibited by both licences regardless of internal use.

**Mitigation available now:** `sources/` is git-ignored; the intake tool refuses to proceed silently. Integration can be developed with sources outside Git.

**What would unblock it:** make the repository **private** (Settings → General → Danger zone → Change visibility). Until then the integrated build cannot be committed to this branch.

---

## Status summary

| ID | Blocker | Status |
|---|---|---|
| B-001 | Sources absent | **Open** (owner input required) |
| B-002 | Internal-use restrictions (per-site licences, no publication, cl. 10 nuance) | **Reassessed** — reuse permitted; owner decisions listed |
| B-003 | No native PHP/MySQL | **Mitigated** (PHP-WASM + SQLite); browser gap remains |
| B-004 | WooCommerce/Elementor not installable | **Open** (allowlist needed) |
| B-005 | Scope vs. session | **Partially mitigated** (roadmap) |
| B-006 | Public repo blocks storing integrated code | **Open** (make repo private) |
| B-012 | Elementor `the_content` "strips wrappers/classes" | **Resolved** (fixture flag, not Elementor) |

## Intake blockers (2026-12-19, after the real packages were merged)

Detail and evidence: `SOURCE-INTAKE-REPORT.md` §6.

| ID | Blocker | Owner | Effect |
|---|---|---|---|
| G-1 | `woodmart-core` >= 1.0.43 plugin not supplied | user | WoodMart cannot reach full functionality |
| G-2 | WoodMart build is AbzarWP-repacked with SourceGuardian `abzarwp/`; dies on every request without the `ixed.8.3.*` loader | user | foundation unbootable; official XTemos package required |
| G-3 | ~~WooCommerce not supplied~~ **RESOLVED 2026-12-19** — WooCommerce 11.4.1 obtained from the GitHub source tag (`codeload.github.com`) and running in the test tree | — | store code now verifiable; `wordpress.org` itself is still blocked |
| G-4 | ParsKala `functions.php` + 14 files ionCube; `RTL_License_*` validates the domain | user (licence) | source reuse impossible; run unmodified only |
| G-5 | Repository is **public** while holding proprietary/encoded packages; agent token gets `403` on the visibility API | **owner** | must be switched to private — cannot be done by the agent |

Nothing above halts work: VIRGOL 2.0.0 boots clean, Elementor + Pro activate, and VIRGOL's four Elementor widgets register (verified). See `../integration/ARCHITECTURE-DECISION.md`.

## Environment blockers (2026-12-19, 40-phase mission)

| ID | Blocker | Owner | Effect |
|---|---|---|---|
| G-6 | Playwright 1.66.1 is present but **no browser binaries**, and `npx playwright install` needs the blocked CDN | environment | no screenshots, no responsive-width or visual verification (Phases 34, 39, 40 cannot be satisfied as written) |
| G-7 | `wordpress.org` egress blocked (still true) | environment | workaround in place: GitHub source tags + `codeload.github.com`; plugin *release assets* remain unreachable (`SSL_ERROR_SYSCALL` on `release-assets.githubusercontent.com`) |
| G-8 | 68 MB of third-party archives committed at repo root of a **public** repository | owner | licence exposure; needs private repo + relocation to release assets |

Workarounds in place: PHP-level render harness for front-end verification (`tests/harness/render.mjs`), so "0 PHP errors" claims are evidence-backed even though "browser verified" claims are not possible yet.
| G-9 | WooCommerce release asset redirects to `release-assets.githubusercontent.com`, which is outside the egress allowlist | environment | WooCommerce still cannot be installed even from GitHub; `wordpress.org` also blocked |

## B-012 — Elementor's `the_content` render path "drops markup wrappers" — **RESOLVED**

_(Formerly filed under B-005; renumbered because B-005 already means "scope vs. session".)_

**Original symptom.** In the harness (Elementor 4.4.3, WP 7.2, PHP 8.3/WASM), widget markup
rendered through Elementor's `the_content` path appeared to lose every `div`/`span` wrapper
and every `class` attribute.

**What it actually was.** The fixture documents were saved with `_elementor_data` but never
flagged `_elementor_edit_mode = builder`, so Elementor did not render them at all; the page
showed theme chrome only, which read as "the widget markup was stripped". With the flag set,
Elementor renders normally.

**Current evidence (re-run on 2026-12-20).**

| Case | Result |
|------|--------|
| Plain post content with `<div class="vgl-wrap">` | wrappers and classes survive |
| Elementor page, Text Editor widget, classes in `editor` | `/vlg-el-text/` renders `<div class="vgl-wrap"><span class="vgl-in">hello editor</span></div>` |
| Elementor Pro product template | full widget tree renders; `elementor-page-<id>`, `elementor-widget-*` classes intact |

Both cases are asserted on every gate run (`tests/probes/elementor_commerce.php`,
`tests/probes/product_template.php`) from real front-end renders — not from
`render_content()`.

**Still not claimed.** No browser binaries exist (G-6), so nothing here is evidence about
visual fidelity, the editor UI, responsive widths or RTL behaviour. This entry clearing
removes a misconception about markup, not the browser limitation.
