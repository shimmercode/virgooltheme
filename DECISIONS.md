# DECISIONS

Chronological decision log. ADR detail: `docs/architecture/ARCHITECTURE-DECISIONS.md`, `docs/integration/ARCHITECTURE-DECISION.md`.

| # | Date | Decision | Rationale | Status |
|---|---|---|---|---|
| D-01 | 2026-12-19 | Never bypass ionCube, SourceGuardian or licence checks | Owner directive, repeated | **standing** |
| D-02 | 2026-12-19 | Internal use only; no resale or third-party redistribution | Owner directive | **standing** |
| D-03 | 2026-12-19 | Do not patch or load `abzarwp/*` to make the WoodMart build run | Third-party protection; §3 | **standing** |
| D-04 | 2026-12-19 | ParsKala source is not reusable (encrypted `functions.php`, domain licence) — behaviour parity only | §3, source evidence | **standing** |
| D-05 | 2026-12-19 | VIRGOL Core lives in a plugin so the commerce layer survives theme changes | Architecture quality | **standing** |
| D-06 | 2026-12-19 | Plugin ownership of Core is decided by inspecting the active theme, not by a constant | Plugins load before themes; constant guarding caused per-request warnings | **standing** |
| D-07 | 2026-12-19 | Theme code boots on `init`, not `plugins_loaded` | WP 6.7+ early-translation notices; the notice was fixed, not muted | **standing** |
| D-08 | 2026-12-19 | ADR-0001 (WoodMart parent + VIRGOL child) **superseded** by ADR-0002 (independent theme) | Blueprint Part 0.2 forbids a WoodMart parent dependency | superseded ADR-0001 |
| D-09 | 2026-12-19 | VIRGOL 2.0.0's codebase is the canonical foundation of the independent theme | Own GPLv2+ code, 136 readable PHP, boots clean, has core/modules/builders/widgets already | **accepted** |
| D-10 | 2026-12-19 | The 0.1.0 foundation moves to `archive/virgol-0.1.0/` rather than being deleted | Preserve previous work (Rule 3) | **done** |
| D-11 | 2026-12-19 | WooCommerce functions get `function_exists`-guarded shims instead of edits at ~100 call sites | A theme must not fatal without WooCommerce; shims never shadow the real API | **accepted** |
| D-12 | 2026-12-19 | WoodMart code may be ported only under GPL with attribution, never as a runtime dependency, never from `abzarwp/` | ADR-0002 consequence + §3 | **accepted** |
| D-13 | 2026-12-19 | WooCommerce shims are allowed, but `WC()` is never faked | a stub object would yield misleading totals; guarded predicates cover the reachable paths | **accepted** |
| D-14 | 2026-12-19 | Do not use `add_responsive_control()` or `add_group_control()` in VIRGOL widgets on Elementor 4.4.3 | both fail in this build (verified by measurement); explicit controls register and work | **accepted** |
| D-15 | 2026-12-19 | Test gate includes a real PHP syntax pass (`token_get_all(TOKEN_PARSE)`) | `php -l` cannot spawn in php-wasm; this catches ParseErrors without shelling out | **accepted** |

## D-16 — Module activation is enforced at wiring time, from one table

**Decision.** All module hooks are registered in `modules/Kernel::wire_hooks()`
from a single table keyed by module id, and only for modules whose id is in
`virgol_active_modules`. An absent option means "fresh install — every module on".

**Why.** Module classes used to wire their own `rest_api_init` callbacks, so the
admin toggle changed a label but left REST routes, shortcodes and admin-post
handlers live. Keying by service name also silently mismatched activation ids.

**Consequence.** Disabling a module now removes its surface for real. Tests that
change the option need a second request: hooks are wired at boot.

## D-17 — Capability checks fall back to `manage_options`

**Decision.** Screen and save guards call `PermissionManager::can_manage()`, which
accepts the custom capability *or* `manage_options`; the explicit capability is
re-granted on `admin_init`.

**Why.** Activation-only grants lock administrators out of the settings they can
already see on upgraded or replaced installs.

**Consequence.** A role editor can still grant `virgol_manage_core` to non-admins;
removing `manage_options` from a role is not a supported way to hide VIRGOL screens.

## D-18 — Storefront chrome reads Core settings, not hard-coded markup

**Decision.** Header/footer customisation is expressed as `header.*` fields in the
Core settings schema and consumed by `VIRGOL_Child\Render\Chrome`, which reads them
through a `flag()` helper that tolerates a missing Core (falls back to the previous
hard-coded behaviour).

**Why.** A settings key that is not in the schema is unreachable from the admin and
silently ignored by `get()` — the announcement text had exactly this defect.

**Consequence.** New chrome options follow the same pattern: schema field first,
then consumption, then a render-level gate assertion.

## D-19 — The theme is the only authoritative Core owner

**Decision.** Core ships in the theme; the `virgol-core` plugin is legacy. A guard
detects coexistence, explains it in the admin, and offers a one-click deactivation
of that plugin alone. No automatic deactivation, no data deletion.

**Why.** Two Core packages on one site is a support hazard (double wiring on the
next update of either side), but silently mutating a customer's plugin list is
worse. The supported path must be explicit and reversible.

**Consequence.** `single_owner` is false whenever the plugin is active, and the
gate asserts it in every scenario. Toggling the plugin does not migrate data: both
packages read `virgol_settings_core`, `virgol_active_modules` and the same tables.

## D-20 — Header and footer layouts are stored objects with a built-in fallback

**Decision.** Layouts live in one option per builder (`virgol_header_layouts`,
`virgol_footer_layouts`), are sanitised field by field, resolve by display
condition + priority, and never replace the built-in chrome: when no layout
applies, the built-in header/footer renders.

**Why.** A builder must be optional and reversible. Storing layouts as options
keeps export/migration simple, and a guaranteed fallback means a broken or deleted
layout cannot leave a site without navigation.

**Consequence.** `all` is a wildcard condition. Empty columns/components render
nothing rather than placeholders. Every save goes through sanitisation, so unknown
components, conditions and colours cannot reach the front end.

## D-21 — Newsletter is a hook, not a list

**Decision.** The footer newsletter form fires `virgol/footer/newsletter_signup`
and stores nothing itself.

**Why.** The theme cannot invent a mail service, and silently keeping addresses in
an option would be a privacy and deliverability problem.

**Consequence.** Without an integration subscriber, signups are validated and
discarded with the success message. A mailing plugin subscribes by hooking that
action.

## D-22 — Card elements are opt-in, integrations are explicit, WC-absence is loud

**Decision.** Every card element is a flag with a global default and a per-instance
override. Elements that need another subsystem (compare, wishlist) only render when
that subsystem is actually present, and Quick View reports "WooCommerce required"
when the store engine is missing.

**Why.** A card button that silently does nothing is worse than no button, and a
card that renders invented prices or stock would be a data-integrity failure.

**Consequence.** Compare is hidden until `virgol/card/compare_enabled` returns true.
Swatches require a variable product. Card unit tests use a stub product and are
labelled as such; they do not count as WooCommerce verification.

## D-23 — Menus stay native, mega behaviour is metadata

**Decision.** Mega menu configuration is stored as post meta on normal WordPress
menu items, edited inside the standard Menus screen. No separate menu builder or
duplicate menu table exists.

**Why.** Users already manage menus in WordPress; a parallel system would fork
navigation into two sources of truth and break menu plugins.

**Consequence.** Every field is validated on save and again on read. Panels only
show featured products/banners that actually exist. The accessibility contract is
markup + keyboard JS, verified by markup assertions here and by browser testing
where a browser is available.

## D-24 — Token coverage is ratcheted per file, not swept globally

**Decision.** Hard-coded visual values are converted one component at a time, and a
baseline records the remaining count per CSS file. Any increase fails the gate.

**Why.** A global search/replace cannot tell an intentional component decision (a
badge hue, an overlay alpha) from an oversight, and it silently changes rendering.

**Consequence.** Every referenced token must also exist as a fallback in
`virgol-layout.css`, so the storefront renders correctly without Core. New CSS
either uses tokens or explicitly increases the baseline in review.

## D-25 — A demo is a validated manifest plus a verified import

**Decision.** Demos are JSON manifests that must pass `DemoLibrary::validate()` and
be imported successfully before they appear as completed. Manifests cover design
identity, header/footer layouts, navigation and pages.

**Why.** Advertising fifteen demos whose content does not exist is the exact kind of
fake progress this project forbids. The importer must be proven before content is
multiplied.

**Consequence.** One demo (`virgol-classic`) is complete and gate-verified; the other
fourteen are briefs in `docs/project/DEMOS.md` and are not counted. Product content
requires WooCommerce and is reported as skipped elsewhere.

## D-26 — One integration layer, and WooCommerce itself is the store engine

**Decision.** All WooCommerce access goes through `VIRGOL\Core\Commerce\*`
(`WooStatus`, `ProductAdapter`, `QueryAdapter`, `VariationAdapter`, `CartAdapter`,
`CustomerAdapter`) with `Integration` as the single lifecycle entry point. Listings use
`wc_get_products()`; ranges/facets are translated inside WooCommerce's own query builder
via `woocommerce_product_data_store_cpt_get_products_query`; orders use `wc_get_orders()`
(HPOS-aware); cart totals are WooCommerce's.

**Why.** `WC_Product_Query` drops unknown query vars *and* silently ignores a passed
`meta_query`, so a hand-built price/attribute filter returns the wrong set without
erroring (measured: 18.50 included in a 30–40 range). Extending WooCommerce's documented
filter keeps one engine and one cache.

## D-27 — The theme's WooCommerce shims are a last resort, never a pre-emption

**Decision.** `WooStubs.php` loads at `after_setup_theme:0` and only when
`class_exists('WooCommerce')` is false and either the plugin is absent from disk or the
request cannot activate it (`! is_admin()`, not WP-CLI). Presence checks use
`WooStatus::active()`, never `function_exists('wc_get_product')`.

**Why.** Defining WooCommerce's global functions before WooCommerce loads makes the
plugin fatal on redeclaration — reproduced here: with the theme active, activating
WooCommerce from wp-admin died in `wc-core-functions.php:249`. Deferring the shims fixed
the activation, and gate step `[17]` now proves activation while the theme is active.

## D-28 — `WooStatus` decides, adapters return empty, never a substitute

**Decision.** When WooCommerce is unavailable every adapter returns an empty array or an
explicit refusal (`woocommerce_unavailable`); nothing fabricates a product, price, total
or order. The compatibility shims exist so predicates do not fatal, not so they can be
mistaken for data.

**Why.** A storefront that invents prices is worse than one that hides the store UI, and
the contract keeps "no WooCommerce" testable (gate step `[17]`).

## D-29 — Test fixtures are real WooCommerce objects, and the store suite is a gate step

**Decision.** `tests/probes/wc_seed.php` builds attributes, terms, products, variations and
reviews through the public CRUD API (idempotent), and gate step `[16]` runs the integration
suite only when a real WooCommerce is present — otherwise it prints an explicit SKIP.

**Why.** Owner directive: simulated WooCommerce must never be reported as real
verification. A silent skip would be equally dishonest, so the skip is printed.

## D-30 — Badges and controls are derived from data, and only appear when the capability exists

**Decision.** “New” and “Hot” badges come from `get_date_created()` and
`get_total_sales()` with filterable thresholds; the compare button appears when the
favorites module really stores a compare list. A product with no such fields gets no
badge and no button.

**Why.** Decorative badges and dead buttons are the classic way a theme lies about a
store. Gate step `[18]` raises the sales counter to 60 and checks the badge appears, then
drops it and checks the badge goes away.

## D-31 — The AJAX filter engine runs WooCommerce's query, not its own

**Decision.** `virgol/v1/shop/filter` maps facets onto `QueryAdapter`
(`wc_get_products()` + the `woocommerce_product_data_store_cpt_get_products_query`
filter). Module hooks on `virgol/shop/filter_query_args` must speak the adapter's
argument shape (`meta` clause list, `include` ids), not raw `WP_Query` args.

**Why.** A parallel `WP_Query` drifted from the archive (wrong price/attribute
intersections) and two modules had already silently broken against it: GeoIran's city
filter set `meta_query` and SearchEngine's synonym expansion relied on `posts_where`.

## D-32 — The cart drawer is a WooCommerce fragment, not a parallel cart

**Decision.** The drawer renders from `CartAdapter::snapshot()` and is registered as the
`div.vgl-cart-drawer` WooCommerce fragment, so quantity changes and AJAX add-to-cart keep
it correct through WooCommerce's own refresh mechanism. It never stores cart state.

**Why.** A drawer with its own copy of the cart is the fastest way to show a total that
disagrees with checkout. Gate step `[22]` compares the drawer subtotal against
`WC()->cart->get_cart_subtotal()`.

## D-33 — Block-rendered store pages are verified for what the server actually emits

**Decision.** For pages WooCommerce renders with blocks (Cart), the gate asserts the block
shell and theme wrapper and verifies server-rendered cart markup via the classic
`[woocommerce_cart]` shortcode page it creates and removes itself.

**Why.** Claiming “cart page verified” from a client-rendered block would be dishonest;
claiming nothing would hide a real regression. The limitation is documented in
TEST-RESULTS.

## D-34 — Elementor widgets query through the same listing engine as the shop

**Decision.** `ProductsGrid` calls `Commerce\QueryAdapter::products()`; it does not build
`wc_get_products()` arguments itself.

**Why.** It had drifted: `include_sale` and `stock_status` are not WooCommerce query keys,
so two panel switches were decorative. A widget that lists “on sale” products must return
exactly what the shop's sale filter returns. Gate step `[23]` cross-checks the rendered
cards against `wc_get_product_ids_on_sale()`.

## D-35 — Elementor widget output is verified through Elementor's renderer

**Decision.** Widget assertions call `render_content()` on an instantiated widget with real
settings; page-level Elementor markup is asserted only where it survives (Pro builder
templates).

**Why.** In this build, Elementor's `the_content` render path drops all `class` attributes
and `div`/`span` wrappers for every widget, its own included (B-005). Asserting page HTML
there would test Elementor's quirk instead of the theme, and would break as soon as the
plugin changes. `render_content()` is the contract the editor and frontend share.

## D-36 — WooCommerce in the harness runs from its source tag with documented shims

**Decision.** The harness runs WooCommerce 11.4.1 from its GitHub source tag, with the
minimal stand-ins in `tests/harness/environment/` for what a release build bundles
(Composer autoloader, Jetpack constants/connection, block scanner, Action Scheduler,
react-admin feature flags). Blueprint is turned off through WooCommerce's own option.

**Why.** The release ZIP is not reachable from this sandbox. Consequence, recorded wherever
results are reported: scheduled actions are recorded and never executed, nothing is
connected to WP.com, and WooCommerce Admin's JS build is absent. Storefront paths (products,
cart, checkout markup, filters, fragments) are real WooCommerce code, and the gate exercises
them with real products.

## D-37 — The shop runtime is verified as a contract, not executed

**Decision.** Without a browser, the AJAX shop is verified by (a) matching every selector
the shipped script queries against the rendered archive, (b) matching the parameter names
it sends against the endpoint's arguments, and (c) dispatching those exact requests
through the REST API and checking the products that come back.

**Why.** A script nobody can run is exactly where drift hides: the attribute filter had
been sending `attr_<taxonomy>` to an endpoint that only reads `attributes`, so the feature
was decorative and every other test still passed. The contract test found it.
