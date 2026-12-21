# TEST RESULTS

Environment: WordPress 7.2 · PHP 8.3 (php-wasm) · SQLite drop-in · **WooCommerce 11.4.1 active** · Elementor 4.4.3 + Pro 4.4.3 · no browser binaries.
Gate: `bash tests/regression.sh` (30 steps; copies `tests/probes/*.php` into the harness and runs real HTTP-equivalent requests plus real front-end renders).
Rebuild the environment with `bash tests/harness/bootstrap.sh` (`--reset` for a clean database).

## Latest run — 2026-12-19, commit `HEAD` after the Elementor product-template unit

**Result: 38 passed, 0 failed (`REGRESSION OK`).**

| # | Step | Evidence |
|---|------|----------|
| 0 | PHP syntax | 159 files, 0 parse errors |
| 1 | Identity / independence | no `Template:` header, `Theme Name: VIRGOL` |
| 2 | Registration | 19 modules, 5 VIRGOL Elementor widgets |
| 3 | Rendering | home non-empty, `errors: []`, clean debug.log |
| 4–5 | Settings, modules, capability, admin screens | round-trip, sanitisation, capability enforced |
| 6–8 | Design tokens, header settings, footer settings | tokens drive the document, real announcement/sticky/footer output |
| 9 | Core ownership guard | theme-only, coexistence, migration, clean install |
| 10–11 | Header and footer builders | save, conditions/priority, styling, fallback |
| 12 | Product card engine | elements, discount, flags, layouts, quick-view endpoint |
| 13–14 | Mega menu, token coverage | fields, nesting, ARIA, token ratchet |
| 15 | Demo library | validation, import of every surface, re-import stability |
| 16–17 | Real WooCommerce | adapters against 11.4.1; honest behaviour with WooCommerce inactive |
| 18–22 | Storefront on real products | cards, archive, filter endpoint, single product, cart page and drawer |
| 23 | Elementor commerce | widget registration, grid on real products, Pro product template, `the_content` keeps wrappers/classes |
| 24 | Shop runtime contract | shipped JS selectors vs rendered archive |
| 25 | Product page contract | 5 product shapes |
| 26 | Cart operations | add/qty/remove/coupon/refresh through real WooCommerce |
| 27 | Quick view | payload, variations, unavailable state, real cart add |
| 28 | Wishlist and compare | durable lists, cap, guest storage, public pages |
| 29 | Shop facets | brands, rating, combined facets, URL state, sorting, pagination, empty recovery |
| 30 | Elementor product templates | category and product-specific conditions, real gallery/price/tabs/related/variations, dynamic tag, sticky bar once, native fallback |

Caveats that still hold: no browser binaries (no visual, responsive or RTL claims), no
Action Scheduler execution, WooCommerce running from its GitHub source tag with harness
shims for the missing `vendor/` tree.

## Earlier run — 2026-12-19, commit `HEAD` after the widget/compat work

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

**Superseded by the milestone-16 run below**, which has a real WooCommerce 11.4.1 in
the test tree. Still not tested in any environment: browser rendering, editor-side
previews, responsive breakpoints, RTL visual comparison (see the "not tested" table).
| 8 | Header settings effect | `GET /` shows the probe announcement text, `virgol-chrome--sticky`, no search form with search disabled, no announcement bar when disabled, `<footer class="vgl-footer">` present |
| 9 | Core ownership | theme-only, coexistence (no duplicate routes/cron, options identical), resolution action, theme update, clean install |
| 10 | Header Builder | admin screen + subscriber refusal, POST sanitisation (unknown component/condition dropped, invalid colour rejected, clamping), front-page layout render (`data-header`, `--vgl-hb-bg`, mobile mode, no search), built-in fallback |
| 11 | Footer Builder | admin screen, newsletter hook fired, layout render (`data-footer`, bg/padding/columns, tel/mailto/social/form/copyright), data-driven column removal, built-in fallback |
| 12 | Product card engine | unit contract with a stub product: elements, `-20%` chip, flags, overlay/list layouts, compare gate, null/empty stability, quick-view REST route + 501 without WooCommerce |
| 13 | Mega menu | 19 assertions: field sanitisation, panel markup, `data-cols`, ARIA attributes, depth-3 nesting, icons/badges, no fabricated featured/banner slots, no `javascript:` URLs |
| 14 | Token coverage ratchet | per-file raw-literal baseline held, token references not reduced, components consume their tokens, every referenced token has a fallback (15 missing definitions found and added) |
| 15 | Demo library | manifest validation (invalid colour/missing menu rejected), import of design + header + footer + menu + pages, WooCommerce content reported as skipped, re-import creates no duplicates |

## Gate after Milestone 16 (P1 WooCommerce foundation) — 24 checks, 0 failed

Same suite as milestone 15, now executed **with a real WooCommerce 11.4.1 active in the
test tree**, plus two new steps.

| # | Check | Evidence |
|---|-------|----------|
| 12 | Product card engine | unit contract with a stub product (elements, `-20%` chip, flags, layouts, compare gate, empty stability) **plus** live Quick View: unknown id → 404, seeded product → real name/price HTML/stock from WooCommerce |
| 15 | Demo library | as before, **plus** with WooCommerce present: 10 demo products created through the CRUD API, tagged `_virgol_demo`, re-import duplicates none |
| 16 | Real WooCommerce integration | 66 assertions against the plugin: `WooStatus` (11.4.1, USD, cart, HPOS), `ProductAdapter` (49.99→34.99, 30 %, 4.5/2 reviews, stock 12, category, out-of-stock, 4 variations, missing id → empty), `QueryAdapter` (category total 4, price ascending, on-sale set, 30–40 range, `pa_color` facet, search, stock, id return, related, on-sale count), `VariationAdapter` (4 variations, 1 sold out, swatch colours `#1e3a8a`/`#b91c1c`), `CartAdapter` (add 2 → 2, subtotal 69.98, update → 104.97, remove, variable-without-variation rejected, real variation accepted), `CustomerAdapter` (guest/unknown → empty), template wrappers |
| 17 | Graceful absence + coexistence | with WooCommerce installed but inactive: no fabricated data in any adapter, cart refuses (`woocommerce_unavailable`), no store hooks hooked, informational admin notice, theme boots — 33 assertions; then **re-activation while the theme is active** succeeds with no redeclaration fatal |

**Environment for step 16–17.** WooCommerce 11.4.1 from the GitHub source tag
(`codeload.github.com`, 46.6 MB zip) with a generated `vendor/autoload_packages.php`
(1659 classes), a minimal `vendor/wc-test-shims.php`, `vendor/block-scanner-shim.php` and
a placeholder `packages/action-scheduler/action-scheduler.php`. 23 `wc_*` tables exist and
were exercised. This is the real plugin, not a stub — but it is still one version on one
SQLite-backed install, so no claim is made beyond the paths listed above.

## Gate after Milestone 17 — 28 checks, 0 failed

| # | Check | Evidence |
|---|-------|----------|
| 12 | Product card engine (unit) | stub-product contract unchanged (elements, chips, flags, layouts, empty stability) |
| 18 | Product cards on real products | 33 assertions from the seeded catalogue: 30 % chip and `del/ins` price HTML, 4.5 rating from real reviews, in-stock line, `ajax_add_to_cart`, new badge from the real creation date, four swatches painted from hex slugs on the variable product, “choose options” instead of a one-click add, sold-out card with no cart action, hot badge appearing at 60 sales and disappearing below the threshold, compare enabled by the favorites module and restored afterwards, missing product renders nothing, `wc-add-to-cart` enqueued |
| 19 | Shop archive (real request) | `/shop/` and `/shop/page/2/` rendered through the theme; 5 cards per page inside `[data-virgol-shop-results]`, toolbar total 14 from `wc_get_loop_prop`, every card id present in the catalogue, Apparel + `pa_color` facets, price range controls, WooCommerce pagination when the catalogue exceeds a page, page 2 a different set, 0 PHP notices |
| 20 | Shop filter endpoint | 19 assertions: total matches `wc_get_products()`, one card per product, category (4), price 30–40 (1, 18.50 excluded), `pa_color=blue` (1), in-stock excludes the sold-out product, on-sale subset excludes non-discounted products, price-ascending starts with WooCommerce's cheapest, search, page count and a different page 2 |

**Still not tested anywhere:** browser rendering, Elementor editor previews, responsive
breakpoints, RTL visual comparison.

## Gate after Milestone 18 — 30 checks, 0 failed

| # | Check | Evidence |
|---|-------|----------|
| 21 | Single product page (real request) | simple and variable product pages rendered: theme gallery/summary/extras columns, WooCommerce gallery, real `add-to-cart` form posting the product id, quantity input, tabs, related products, benefits row, sticky bar with threshold, variations form with `data-product_variations` and both `pa_color`/`pa_size` selects, “choose options” in the sticky bar, canonical URL |
| 22 | Cart page and drawer | classic cart page with a real `?add-to-cart` request: cart form, cart line for the added product, totals table, coupon form, update-cart, checkout action, theme container; the store's Cart-block page inside the theme template; drawer: real line names/keys/quantity, WooCommerce subtotal (`$۶۹.۹۸`), cart/checkout links, `role="dialog"`/`aria-modal`, close control, registered fragment `div.vgl-cart-drawer`, empty state with no stale lines |

**Known limitation.** The store cart page is WooCommerce's Cart *block*; its line items are
rendered client-side, so server HTML only carries the block shell. Server-rendered cart
markup is verified through the classic `[woocommerce_cart]` shortcode.

## Gate after Milestone 19 — 31 checks, 0 failed

| # | Check | Evidence |
|---|-------|----------|
| 2 | Elementor widget registration | 4 VIRGOL widgets registered in the VIRGOL panel category |
| 23 | Elementor commerce widgets | grid rendered through `render_content()` on the real catalogue: 4 cards for 4 in-stock products, sold-out product absent, prices ascending by each product's own price (18.5, 34.99, 59, …), real permalinks/names/`add-to-cart` links; `sale_only` returns only products WooCommerce reports on sale; category tiles show real `product_cat` names, archive links and counts; Elementor Pro product template replaces the single-product layout while the theme's sticky buy bar (bound to `woocommerce_after_single_product`) still renders inside it |

**Environment note.** The harness was rebuilt after the sandbox reset: WordPress 7.2,
WooCommerce 11.4.1 (source tag + documented shims), Elementor/Pro 4.4.3, PHP 8.3/WASM,
SQLite. See `tests/harness/README.md`. Consequences of the source-build shims: no Action
Scheduler execution, no WP.com connection, no WooCommerce Admin JS build.

**Elementor limitation (B-005).** Widget markup rendered through Elementor's `the_content`
path loses `div`/`span` wrappers and all `class` attributes in this build — reproduced with
Elementor's own Text Editor widget on a stock theme, so not a theme defect. Widget output is
verified through `render_content()`; Pro builder templates (which render outside
`the_content`) are verified at page level.

## Gate after Milestone 20 — 32 checks, 0 failed

| # | Check | Evidence |
|---|-------|----------|
| 24 | Shop runtime contract | all ten `data-virgol-*` selectors the script queries exist in the rendered archive; `VirgolChild` localised with `restRoot`/nonce; runtime enqueued; no stale `attr_*` parameter; `attributes[pa_color][]` returns exactly the products carrying that term; `categories` returns the category tree; `on_sale`/`in_stock` cross-checked against WooCommerce; `price_min`/`price_max` bound the set; `orderby=price` ascending; `page` honoured; response carries `html`, `foundText`, `found`, `pages` |

**Defect fixed.** The runtime sent attribute filters as `attr_<taxonomy>`; the endpoint
reads `attributes`. Attribute checkboxes did nothing before this milestone.
