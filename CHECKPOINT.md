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

## Milestone 7 — Admin lockout, destructive settings reset, module hook gating

**Defects found by probes (all fixed):**

1. **Administrators could be denied every save.** `virgol_manage_core` is granted
   only inside `Kernel::activate()`. A site that was upgraded, migrated, or whose
   theme was swapped never runs that hook, so the settings/logs screens rendered
   (menu registered under the same cap) but `handle_save()` rejected the POST with
   a 403. Fix: `PermissionManager::can_manage()` — the same verdict as `can()`
   (custom cap OR `manage_options`) — used by both guards, plus an idempotent grant
   on `admin_init` so granular roles still receive the explicit capability.
2. **Invalid input silently reset a stored setting.** `SettingsSchema::sanitize()`
   returns the field default for an invalid value, and `SettingsStore::set()` wrote
   it, so a stale or tampered enum overwrote a valid stored choice. Fix: a rejected
   write is now a no-op (`set()` returns the current value).
3. **Disabled modules still exposed their endpoints.** Seven module classes
   registered `rest_api_init` in their constructors, bypassing activation; the
   kernel's wiring table also used container service keys (`otp`, `tracking`,
   `postal`) where activation needs module ids (`otp-auth`, `order-tracking`,
   `postal-label`), and `address-book` was never wired at all. Fix: every hook is
   wired from one table in `modules/Kernel::wire_hooks()`, keyed by module id and
   gated by `enabled()`, which treats an absent `virgol_active_modules` option as
   "fresh install: everything on" and membership otherwise. Constructor
   self-registration removed from `AccountSecurity`, `AddressBook`, `Favorites`,
   `Loyalty`, `OrderTracking`, `Wallet`, `Warranty`.

**Proof:** `tests/probes/{settings_modules,admin_smoke,design_effect,mg_default,
mg_wallet_check,mg_none_check}.php` — all folded into the gate. Admin screens
render for an administrator (24827 / 16518 / 60048 / 2488 bytes) and refuse a
subscriber. Design settings change the emitted `--vgl-*` block and the rendered
document. With `virgol_active_modules = [wallet]` only wallet routes exist; with
an empty list no module route exists; with the option absent all 37 VIRGOL routes
return. Gate: **12 checks, 0 failed**.

**Environment finding:** the sandbox had the legacy `virgol-core` *plugin* active
next to the theme's own `app/`, so Core and module wiring ran twice. The theme was
verified standalone with that plugin deactivated (`VIRGOL\Core\Kernel` and
`virgol()` still resolve from the theme). A duplicate Core owner is a genuine
deployment hazard for the unified installer and is recorded as an open item.

**Known limits:** no browser is available, so the above is request-level evidence
(PHP responses, registered routes, rendered bytes) — not visual verification.

## Milestone 8 — Header/footer settings with verified frontend effect

The storefront chrome (`inc/Render/Chrome.php`) was fixed markup: the announcement
text already read a settings key (`announcement_text`) that **did not exist in the
schema**, so the customisation path was dead — every site showed the built-in
message.

Added a `header` settings section (4 fields, schema now 28 fields across logging,
api, dashboard, data, design, header, sms) and made the chrome consume it:

| Field | Type | Effect |
|-------|------|--------|
| `header.show_announcement` | bool | announcement bar renders only when on |
| `header.announcement_text` | string | replaces the built-in shipping message |
| `header.show_search` | bool | product search form in the main row |
| `header.sticky` | bool | adds `virgol-chrome--sticky` (CSS: sticky main row) |

**Proof (real front-end requests, not in-process calls):** with the settings set,
`GET /` renders `PROBE-HEADER-TEXT`, `class="virgol-chrome virgol-chrome--sticky"`,
zero `data-virgol-search` forms; with the announcement disabled the bar disappears;
`<footer class="vgl-footer">` is present in every render; the settings are then
restored to defaults by removing the keys.

Gate: **13 checks, 0 failed** (step 8 added).

## Milestone 9 — Duplicate Core protection (single authoritative Core)

**Problem.** The legacy `virgol-core` plugin could stay active next to the theme's
own `app/`. The plugin had a private early-return guard, so nothing visibly broke —
but the conflict was invisible, unexplained and unresolvable from the UI.

**Implemented (`virgol/app/CoreGuard.php` + guarded constants).**

- One owner decision per request: `theme` / `plugin` / `none`, plus the real
  location of the loaded `Kernel` class (`kernel_in_theme`).
- Duplicate detection (`duplicate`, `single_owner`) and a `diagnostics()` payload.
- Admin notice explaining the conflict, with the data-safety guarantee spelled out.
- One-click resolution: `admin-post` action, nonce (`virgol_core_duplicate_nonce`)
  and `activate_plugins` capability; deactivates **only**
  `virgol-core/virgol-core.php`, keeps the files, deletes nothing.
- All 29 theme constants are now defined only if absent, so a plugin that loads
  first produces no warnings and no silent override.
- `SettingsStore::seed_defaults()` + installer call: a clean install now persists
  its schema defaults (28 fields) instead of keeping them in memory until the first
  save.

**Evidence (gate step 9).** Theme only → owner `theme`, `single_owner=true`.
Both packages → `duplicate=true`, identical REST route set (37) and identical cron
set, settings/module options byte-identical. Resolution action → plugin inactive,
files kept, settings and module state preserved, route count unchanged. Theme
update with plugin present → state preserved. Clean install → settings row created,
19 modules, capability granted, single owner.

**Docs.** `docs/audit/CORE-OWNERSHIP.md` (owner table, scenario matrix, supported
migration path, explicit "what the guard does not do").

Gate: **14 checks, 0 failed**.

## Milestone 10 — Header Builder

Headers are now first-class objects instead of four global switches.

- `app/Chrome/HeaderLayouts.php`: option-backed store (`all/get/save/delete/
  duplicate/ensure_default`), per-field sanitisation (unknown components and
  conditions dropped, colours validated, height/priority clamped), display
  conditions, priority resolution, explicit fallback layout.
- `inc/Render/HeaderRenderer.php`: rows and component order, alignment, sticky,
  transparent, per-device visibility, drawer/inline mobile, scoped CSS custom
  properties (`--vgl-hb-bg/text/height/border/radius/shadow`).
- `Chrome`: search/account/wishlist/cart extracted into one component
  implementation shared by the built-in header and the builder.
- `app/Admin/HeaderPage.php` under **VIRGOL → سازنده هدر**: list, create, edit,
  duplicate, delete (nonce + capability on every action).

**Fixed during this milestone:** `all` was treated as a literal condition tag, so
a wildcard layout never matched a real request (a front page context is `front`,
not `all`). `all` is now a wildcard in both the header and footer stores.

**Verified (gate step 10):** admin list 1890 B and form 8871 B, subscriber refused,
POST save sanitises unknown component/condition (dropped), invalid colour
(rejected), height 999→200, priority 500→5; `GET /` renders `data-header="admin-made"`,
`--vgl-hb-bg:#abcdef`, `vgl-hb--mobile-inline`, no search form; after reset the
built-in header returns.

## Milestone 11 — Footer Builder

- `app/Chrome/FooterLayouts.php`: same store contract as headers, with column types
  that reference real data (`about`, `menu`, `contact`, `social`, `newsletter`,
  `text`, `links`), optional services strip, payment badges and copyright.
- `inc/Render/FooterRenderer.php`: renders columns, scoped style variables
  (`--vgl-footer-bg/text/padding/border/count`), grid that counts *populated*
  columns, and omits any column without data — no placeholder headings, no invented
  contact details.
- Nine new `footer.*` settings (description, address, phone, email, instagram,
  telegram, whatsapp, copyright with `{year}`, newsletter note).
- Newsletter is an integration point, not a fake mail service: the form posts to
  `admin-post`, the handler verifies the nonce, validates the address and fires
  `virgol/footer/newsletter_signup`.
- `app/Admin/FooterPage.php` under **VIRGOL → سازنده فوتر**.

**Verified (gate step 11):** admin list/form render; the newsletter endpoint fired
with `buyer@example.test`; `GET /` shows `data-footer="store"`, background
`#102030`, padding `60px`, five populated columns, `tel:`, `mailto:`, the Instagram
URL, the newsletter form and `© 2026 VIRGOL demo store`; after clearing the contact
and social settings those columns disappear and the grid shrinks to three; after
reset the built-in footer returns.

## Milestone 12 — Product Card Engine

The card renderer already covered image, badge, title, rating, price, stock,
add-to-cart and four presets. It now also carries the elements a commercial card
needs, all bound to real product data:

| Element | Implementation |
|---------|----------------|
| Hover image | second gallery image, only when the product has one, CSS cross-fade |
| Discount chip | `-N%` computed from real regular/sale prices, skipped when the numbers do not support a discount |
| Swatches | variable products only, from `wc_get_product_terms()`; hex term slugs become inline colours, others become modifier classes; capped at six with `+N` |
| Quick View | button + `virgol/v1/quick-view/{id}` REST endpoint + dialog JS with keyboard/Escape handling and a product-page fallback |
| Wishlist | button wired to the favorites module REST route, `aria-pressed` state |
| Compare | control appears only when an integration registers via `virgol/card/compare_enabled` — never a dead button |
| Element visibility | 13 flags in a new `card` settings section; explicit per-instance arguments always win over globals |
| Layout variants | grid, list, overlay (CSS in `virgol-woo.css`) |

**Honesty boundary.** WooCommerce is not installed in this environment, so the card
was tested as a **unit contract** with a stub product object implementing only the
methods the renderer calls (`tests/probes/card_unit.php`, 19 assertions). This is
not WooCommerce integration verification. The WC-absent path is verified separately:
a null product renders `''`, an empty list renders `''`, and Quick View answers
`virgol_woocommerce_required` (501) instead of inventing data — the shims define
`wc_get_product()`, so the endpoint checks for the `WooCommerce` class itself.

Gate: **17 checks, 0 failed**.

## Milestone 13 — Mega Menu engine

Native WordPress menus stay the source of truth; item meta adds what a mega menu
needs. `inc/Render/MenuItemFields.php` adds per-item fields in the menu editor —
column count (0–4), icon class, badge text + tone (hot/new/sale), featured product
id, banner image id + link — and validates every value on save (`absint` ids,
clamped columns, sanitised icon class, whitelisted tone, `esc_url_raw` link).

`inc/Render/MegaWalker.php` was rewritten around that meta:

- depth 0 opens a full-width panel with `data-cols` (2/3/4/auto);
- depth 1 renders panel columns, depth 2+ renders a nested `vgl-mega__sub` list;
- every parent gets a separate toggle button with `aria-expanded`, `aria-haspopup`
  and `aria-controls` pointing at the panel id, so the link still navigates;
- badge text/tone and icons come from meta, with the legacy `vgl-hot`/`vgl-new`
  CSS classes still supported;
- featured product slot renders through the card engine **only** when the product
  exists and WooCommerce is present; banner slot only for an existing attachment.

Behaviour: `assets/js/virgol-chrome.js` handles hover/focus intent, click toggles,
Escape (closes and returns focus to the toggle), ArrowUp/ArrowDown traversal, and
the mobile accordion. CSS (`virgol-chrome.css`) covers columns, nested lists,
badges, focus rings, the accordion and the drawer, using logical properties so RTL
and LTR share one implementation. Without JavaScript every link still works.

**Verified (gate step 13):** 19 assertions — clamping 99→4, invalid tone→hot, icon
sanitised, `javascript:` banner URL rejected, panel markup, `data-cols="3"`,
`aria-expanded`/`aria-controls`/`aria-haspopup`, depth-3 nesting, icon and badge
rendered, no featured/banner slot for missing data, no unsafe URL in the markup,
drawer renders.

**Not verified:** keyboard traversal and hover intent are browser behaviours; this
environment has no browser (BLOCKERS G-6). The markup contract and JS source are
verified, not the interaction.

## Milestone 14 — Design-token coverage (ratchet, not blind replacement)

Hard-coded values were treated per component instead of being swapped globally:

**New tokens** (resolver + `virgol-layout.css` fallbacks, so the theme still renders
without Core): `--vgl-color-on-primary`, `--vgl-color-hover`, `--vgl-color-ring`,
`--vgl-color-primary-soft`, `--vgl-color-primary-hover`, `--vgl-color-warning`,
`--vgl-color-warning-soft`, `--vgl-color-danger-soft`, `--vgl-color-surface-2`,
`--vgl-overlay`, `--vgl-badge-hot/new/sale`, `--vgl-shadow-lg`,
`--vgl-shadow-primary`, `--vgl-font-size-sm`, `--vgl-font-display`,
`--vgl-announce-bg`, `--vgl-grid-gap`, `--vgl-cols`, and a 4px spacing scale
(`--vgl-space-1…12`).

**Conversions made deliberately** (10 values across the components written in
milestones 10–13): menu badges → `--vgl-badge-*`; discount chip and newsletter
button text → `--vgl-color-on-primary`; Quick View scrim → `--vgl-overlay`;
component gaps/padding → spacing tokens. Values that are intentional component
decisions keep their literal and are counted, not hidden.

**Ratchet test** (`tests/probes/token_audit.php`, gate step 14): per CSS file it
records raw colour literals (excluding `var()` fallbacks) and token references,
compares them with `tests/baselines/css-tokens.json`, and fails when a file gets
worse. It also asserts that named components consume their token and that every
referenced token has a fallback definition.

**Bug caught by the new test:** 15 tokens were referenced by CSS with no fallback
definition — the theme would have rendered those components unstyled with Core
absent. All are now defined.

Gate: **19 checks, 0 failed**.

## Test taxonomy

`docs/project/TEST-TAXONOMY.md` classifies every probe as unit, integration or
WordPress-runtime, lists what each level may and may not claim, records that browser
tests are unavailable here, and provides the manual verification checklist required
before release.

## Milestone 15 — Demo library (architecture verified, one demo complete)

`app/Theme/DemoLibrary.php` treats a demo as a validated manifest plus a verified
import, not a list entry:

- manifests live in `virgol/demo/manifests/*.json` and are validated (required
  keys, 6-digit palette, header components, footer columns, menu items, page
  slugs);
- import applies the design identity (palette, primary/secondary colour, font,
  base size, radius), creates the header and footer layouts under
  `demo-<id>` as the fallback, builds the navigation menu (two-pass: items, then
  parents by title) and assigns it to `virgol-primary`, and creates pages matched
  by slug;
- product content runs only when WooCommerce is active and is otherwise reported
  in `skipped` — never fabricated;
- re-import is idempotent (layouts overwritten by id, menu reused, page slugs
  matched, menu item count stable);
- a successful import is recorded in `virgol_demo_active`, so "completed" reflects
  a real run;
- admin endpoint `admin_post_virgol_demo_library_import` (nonce + capability).

**One demo is complete and verified:** `virgol-classic`. `docs/project/DEMOS.md`
lists it in the status table and sets out 14 *planned* identities as briefs, which
are explicitly not counted as delivered demos.

**Verified (gate step 15):** 22 assertions — manifest loads and validates, invalid
colour and missing menu are rejected, import applies design (`#0f5ef7`,
`vazirmatn`), header components match the manifest, footer has four columns, menu
and five items created with two nested, location assigned, page created, product
content reported as skipped without WooCommerce, import recorded, and a second run
duplicates nothing.

## Milestone 16 — WooCommerce integration foundation (P1), verified against a real store

- Branch `arena/72f399f0-virgooltheme`.
- Changed subsystems:
  - `virgol/app/Commerce/WooStatus.php` — single presence/version/currency/HPOS/cart
    probe; detection uses `class_exists('WooCommerce') && defined('WC_VERSION')` so the
    theme's own shims are never mistaken for the store.
  - `virgol/app/Commerce/ProductAdapter.php` — normalises a real `WC_Product`
    (price/sale/discount, rating+count, stock, categories/tags, attributes, gallery,
    add-to-cart URL/verb). Unknown or missing products return `array()`, never a stub.
  - `virgol/app/Commerce/QueryAdapter.php` — every listing goes through
    `wc_get_products()`/`wc_get_product()`; ranges and facets are translated inside
    WooCommerce's own query builder through the documented
    `woocommerce_product_data_store_cpt_get_products_query` filter.
  - `virgol/app/Commerce/VariationAdapter.php` — attributes, per-variation availability,
    price, image and swatch colours (hex slugs) from WooCommerce variation objects.
  - `virgol/app/Commerce/CartAdapter.php` — reads and mutates `WC()->cart` only through
    the official API; totals are WooCommerce's, notices are passed through.
  - `virgol/app/Commerce/CustomerAdapter.php` — orders via `wc_get_orders()` (HPOS-aware,
    no direct SQL, no `wp_posts` assumptions).
  - `virgol/app/Commerce/Integration.php` — one authoritative lifecycle entry point:
    boot guard, template wrapper compatibility, activation/deactivation work, admin
    notice when the store is missing or too old. Nothing is installed, activated,
    deactivated or deleted automatically.
  - `virgol/functions.php` + `virgol/inc/Compat/WooStubs.php` — the WooCommerce shims
    are now loaded at `after_setup_theme:0` and **only** when WooCommerce cannot load in
    the request (absent, or installed-but-inactive outside wp-admin/WP-CLI). Before this,
    a site with the theme active could not activate WooCommerce at all: the shims
    declared `wc_get_template_part()` first and WooCommerce then fataled on redeclaration.
- Environment: real WooCommerce **11.4.1** now runs in `/tmp/wp` (from the GitHub source
  tag via `codeload.github.com`, with a generated `vendor/autoload_packages.php`, a
  minimal `vendor/wc-test-shims.php`, `vendor/block-scanner-shim.php` and a placeholder
  Action Scheduler package file). 23 `wc_*` tables, `WC()->cart`, `wc_get_product()`.
- Tests executed:
  - `tests/probes/wc_integration.php` — 66 assertions against the real plugin: simple
    (49.99 → 34.99, 30 % discount, 4.5 rating from two real reviews, stock 12), sold out,
    variable (4 variations, 2 attributes), missing-product honesty, category/price/
    attribute/search/stock/on-sale/related queries, variation swatches, cart
    add/update/remove with WooCommerce totals (69.98, 104.97), variable-without-variation
    rejection, HPOS-safe customer orders, template wrappers.
  - `tests/probes/wc_absent.php` — 33 assertions with WooCommerce installed but inactive:
    no fabricated data anywhere, cart refuses instead of pretending, no store hooks,
    informational (not error) admin notice, theme still boots and enqueues.
  - `tests/probes/wc_seed.php` — idempotent fixtures built through the public CRUD API
    (verified from an empty catalogue and on a second run).
- Gate: **24 checks, 0 failed** (`REGRESSION OK`), including new steps `[16]` real
  WooCommerce integration and `[17]` graceful absence + activation coexistence. Steps 12
  (quick view) and 15 (demo products) now assert both store states instead of assuming
  WooCommerce is absent; with a real store the demo import creates 10 real products and a
  re-import duplicates none.
- Defects found and fixed on the way: shim-before-WooCommerce redeclare fatal on plugin
  activation; `WC_Product_Query` silently ignoring `meta_query`/`tax_query` (ranges and
  facets now use the documented filter); WooCommerce 11 removed
  `wc_get_attribute_taxonomy_id_by_name()` (use `wc_get_attribute_taxonomies()`);
  harness gaps for `Automattic\Block_Scanner` and the Action Scheduler package.
- Still not proven: card/shop/product-page rendering driven by these adapters (P2–P5),
  Elementor commerce widgets (P7), browser and RTL verification.

## Milestone 17 — Product cards, shop archive and AJAX filters on real WooCommerce

- Changed subsystems:
  - `virgol/builder/Product/CardRenderer.php` — sale/new/hot badges derived from real
    fields (`is_on_sale`, `get_date_created`, `get_total_sales`) with a shared
    `discount_percent()` helper, plus `wc-add-to-cart` enqueued for cards rendered
    outside the shop loop (home sections, builder templates, Elementor grids).
  - `virgol/inc/Shop/ProductActions.php` — the compare control now appears because the
    favorites module genuinely stores a compare list (durable table, per-user index,
    cap 4), not because a hard-coded flag says so.
  - `virgol/inc/Shop/ArchiveLayout.php` — fixed the archive markup: the
    `[data-virgol-shop-results]` wrapper used to close *before* the product loop, so
    cards rendered outside the node the AJAX filter replaces. Result count now comes
    from WooCommerce's loop props (`wc_get_loop_prop`) and shows a real “showing X–Y of N”
    range; the sort select reflects the current `orderby`.
  - `virgol/inc/Shop/Filters.php` — the filter engine no longer builds a `WP_Query`; it
    maps request facets onto `VIRGOL\Core\Commerce\QueryAdapter` (`wc_get_products()`),
    with ranges/facets translated inside WooCommerce's query builder.
  - `virgol/app/Commerce/QueryAdapter.php` — `meta` clause list + `rand` ordering.
  - `virgol/modules/Modules/GeoIran.php`, `SearchEngine.php` — their
    `virgol/shop/filter_query_args` hooks were ported to the new argument shape (city
    meta clauses; synonym search resolved to an explicit id union) so both keep working
    on the WooCommerce query.
- Defects found and fixed: cards outside the AJAX wrapper; a dead result-count
  expression (`(int) wc_get_products(...) ? 0 : 0`); a default `order => DESC` that
  overrode price-ascending sorting; two module hooks silently ignored by the new query.
- Tests: new probes `card_real.php` (33 assertions), `shop_archive.php` (20),
  `shop_filter.php` (19), plus the temporary `loop_shop_per_page` fixture so pagination
  is exercised with a small catalogue.
- Gate: **28 checks, 0 failed** — new steps `[18]` product cards on real products,
  `[19]` shop archive rendered by a real request (including page 2), `[20]` filter
  endpoint on WooCommerce's own query.

## Milestone 18 — Product page extras, cart page and cart drawer on real WooCommerce

- Changed subsystems:
  - `virgol/inc/Shop/ProductPage.php` — sticky buy bar (real thumbnail, name, price HTML
    and the product's own cart action; “choose options” jumps to the real variations
    form) and a filterable benefits row under the summary.
  - `virgol/assets/js/virgol-product.js`, `virgol/assets/css/virgol-woo.css` — sticky bar
    behaviour and styles, all consuming design tokens.
  - `virgol/inc/Shop/CartDrawer.php` — drawer built from
    `CartAdapter::snapshot()` (line items, quantities, WooCommerce line totals and
    subtotal), registered as the WooCommerce fragment `div.vgl-cart-drawer`, with an
    accessible dialog shell, focus handling and an honest empty state.
  - `virgol/assets/js/virgol-cart-drawer.js`, `virgol/assets/css/virgol-shop.css` — open on
    the header cart trigger or WooCommerce's `added_to_cart`, Escape/backdrop close,
    focus trap, `wc_fragment_refresh` integration, rebinding after fragment swaps.
  - `virgol/inc/Kernel.php` — both services registered once.
- Environment: the harness `front.php` now populates `$_REQUEST` from the query string
  (WooCommerce form handlers read `$_REQUEST`), which made real `?add-to-cart` requests
  testable.
- Tests: `product_page_probe.php` (23 assertions on the simple and variable product
  pages), `cart_page_probe.php` (24 assertions: classic cart page with a real line,
  the store's Cart-block page, drawer contents, fragment registration, empty state),
  `cart_fixture.php` / `cart_fixture_cleanup.php` fixtures.
- Defect found and fixed: two CSS additions referenced `--vgl-radius-md` and
  `--vgl-container`, which the token ratchet (step 14) rejected — mapped to the existing
  `--vgl-radius-lg` and `--vgl-layout-container` instead of inventing tokens.
- Known limitation recorded: the store's own cart page uses WooCommerce's **Cart block**,
  whose items are rendered client-side; the probe therefore verifies that page's block
  shell and the server-rendered cart through the classic `[woocommerce_cart]` shortcode.
- Gate: **30 checks, 0 failed** — new steps `[21]` product page and `[22]` cart + drawer.

## Milestone 19 — Elementor commerce widgets, and a rebuilt harness

- Changed code:
  - `virgol/integrations/Widgets/ProductsGrid.php` — the widget now queries through
    `Commerce\QueryAdapter` (the same listing engine as the shop archive and the REST
    filter endpoint). Defect fixed: it used to pass `include_sale` and `stock_status` to
    `wc_get_products()`, which are not WooCommerce query keys, so “on sale only” and
    “in stock only” silently did nothing.
- New verification:
  - `tests/probes/elementor_commerce.php` — widget registration and panel category,
    grid rendered through Elementor's own renderer on the real catalogue (card count
    against the in-stock catalogue, the sold-out product excluded, prices ascending by
    each product's own price, real permalinks/names/add-to-cart links), `sale_only`
    cross-checked against `wc_get_product_ids_on_sale()`, category tiles against real
    `product_cat` terms with real links and counts, and Elementor Pro's WooCommerce
    Builder replacing the single-product layout while the theme's hook-bound extras
    (sticky bar) keep working inside the template.
  - `tests/probes/elementor_fixture.php` / `elementor_cleanup.php` — fixtures written
    through Elementor's documents API and Pro's conditions API, removed afterwards.
  - Gate step `[23]`; gate is now **31 checks, 0 failed**.
- Environment: the sandbox was reset between sessions (the WordPress tree, PHP-WASM
  runner and WooCommerce vendor shims all live outside Git). The harness was rebuilt from
  the tags and the zip files in the repository root, and the source-build shims plus the
  mu-plugins are now committed under `tests/harness/environment/` with
  `tests/harness/README.md` so the environment is reproducible.
- Harness defects fixed while rebuilding: `activate.php` fired `init` twice (Elementor
  re-registered its elements and fataled), read a class that no longer exists, and
  `front.php` did not populate `$_REQUEST` (WooCommerce form handlers read it).
- Known limitation recorded as **B-005**: Elementor's `the_content` render path in this
  build drops `div`/`span` wrappers and all `class` attributes for *every* widget
  (reproduced with a core widget on a stock theme), so widget output is asserted through
  `render_content()` and page-level markup only where it survives.

## Milestone 20 — Shop runtime contract (and the attribute filter that never ran)

- Defect found and fixed: `virgol/assets/js/virgol-shop.js` sent attribute filters as
  `attr_<taxonomy>`, a parameter the REST endpoint has never read — every attribute
  checkbox in the archive was decorative. The runtime now sends the documented
  `attributes[pa_color][]` shape, and values are encoded defensively.
- New verification `tests/probes/shop_runtime_contract.php` (gate step `[24]`):
  every `data-virgol-*` selector the script queries is present in the rendered archive,
  `window.VirgolChild` is localised with `restRoot` and a nonce, the script is enqueued,
  no stale `attr_` parameter remains, and the **exact requests the script builds** are
  dispatched through the REST API: attribute filters return precisely the products
  carrying that term, category filters return the category tree, `on_sale`/`in_stock`
  cross-check against WooCommerce, price bounds hold, `orderby=price` is ascending and
  `page` is honoured. The response shape the script consumes (`html`, `foundText`,
  `found`, `pages`) is asserted too.
- No browser is involved: this verifies the contract between markup, script and endpoint,
  not the runtime behaviour of a real browser (that stays blocked, B-003).
- Gate: **32 checks, 0 failed**.
