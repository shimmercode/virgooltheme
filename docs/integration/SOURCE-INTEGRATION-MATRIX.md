# SOURCE INTEGRATION MATRIX

> Phase-B deliverable (directive §6). **Status vocabulary is strict:** `VERIFIED` means the original implementation was exercised in a real WordPress and behaved as described; `PLANNED` means the source path is located and the integration method is decided but no code is wired yet; `BLOCKED` means a licence/protection/dependency condition prevents integration; `REFERENCE` means the source cannot be used and only informs an independent implementation.
> A file with a similar name is **not** integration. Nothing in this document claims integration on the basis of naming.
> Legend for "Target": `WM` = WoodMart parent (untouched), `CT` = VIRGOL child theme, `CP` = VIRGOL Core plugin, `EL` = Elementor configuration.

## 1. WoodMart — storefront foundation (`WM`, unmodified)

Inventory facts: 830 PHP · 70 WooCommerce templates · 23 header elements · 34-file header builder · 51 shortcodes · 150 Elementor-related PHP · 1,961 admin PHP · 16 demo-import files.
Global status: **BLOCKED at runtime** — the delivered build dies in `abzarwp/abzarwp-v14.php` (SourceGuardian) before rendering anything. All rows below are `PLANNED` (path located, method decided) until the official build + `woodmart-core` arrive.

| # | Subsystem | Original path(s) | Integration method | Target | Status | Notes / adaptation |
|---|---|---|---|---|---|---|
| W-01 | Theme bootstrap & lifecycle | `functions.php`, `inc/classes/`, `inc/configs/` | use as-is; child theme hooks only | WM | PLANNED | never edit; `abzarwp` require is the blocker, not our code |
| W-02 | Options framework / theme settings | `inc/admin/`, `inc/admin/settings/`, `inc/modules/theme-settings-backup/` | reuse; VIRGOL settings page links into it instead of duplicating keys | WM+CT | PLANNED | dedupe: VIRGOL must not own a second option namespace for the same setting |
| W-03 | Header builder | `inc/modules/header-builder/` (34 PHP), `header-elements/` (23 types) | reuse engine; CT registers extra element types via WoodMart's element API | WM+CT | PLANNED | VIRGOL's own `builder/` must not compete |
| W-04 | Footer builder | `inc/modules/layouts/` | reuse | WM | PLANNED | |
| W-05 | Mega menu | `inc/modules/mega-menu-walker/class-mega-menu-walker.php`, `inc/integrations/elementor/elements/class-mega-menu.php` | reuse | WM | PLANNED | |
| W-06 | Navigation / mobile nav | `header-elements/burger.php`, `inc/modules/mobile-optimization.php` | reuse + style tokens | WM+CT | PLANNED | |
| W-07 | WooCommerce integration core | `inc/integrations/woocommerce/` | reuse | WM | PLANNED | |
| W-08 | Shop archive / loop | `woocommerce/archive-product.php`, `content-product*.php` (9 card variants) | reuse all card variants; CT only styles | WM | PLANNED | VIRGOL 2.0.0's `woocommerce/content-product.php` override is retired to avoid a competing card system |
| W-09 | Product page | `woocommerce/content-single-product.php`, `woocommerce/single-product/` | reuse | WM | PLANNED | same dedupe rule as W-08 |
| W-10 | Gallery | WoodMart product-gallery module (`inc/integrations/woocommerce/modules/`) | reuse (zoom/video/thumbs) | WM | PLANNED | |
| W-11 | Quick view | `woocommerce/content-quick-view-{vertical,horizontal}.php`, `woocommerce/quick-view/`, `js/scripts/wc/quickView.js` | reuse | WM | PLANNED | |
| W-12 | AJAX search | `inc/shortcodes/ajax-search.php`, `inc/modules/search.php` | reuse | WM | PLANNED | |
| W-13 | AJAX filters / layered nav | WoodMart shop filters module | reuse | WM | PLANNED | |
| W-14 | Wishlist | `js/scripts/wc/wishlist.js`, `wishlistGroup.js` + WC module | reuse | WM | PLANNED | VIRGOL `Favorites` module must defer when WoodMart wishlist is on |
| W-15 | Compare | `header-elements/compare.php`, `js/scripts/wc/woodmartCompare.js` | reuse | WM | PLANNED | |
| W-16 | Recently viewed | WoodMart WC module | reuse | WM | PLANNED | |
| W-17 | Swatches | `js/scripts/wc/swatchesOnGrid.js`, `swatchesVariations.js`, `swatchesLimit.js` | reuse | WM | PLANNED | |
| W-18 | Sticky add-to-cart / sticky toolbar | `inc/modules/sticky-toolbar.php`, `js/scripts/wc/stickySidebarBtn.js` | reuse | WM | PLANNED | |
| W-19 | Cart drawer | `woocommerce/cart/mini-cart.php`, `js/scripts/wc/cartWidget.js` | reuse | WM | PLANNED | |
| W-20 | Product labels / badges | WoodMart WC module | reuse | WM | PLANNED | |
| W-21 | Brands | `inc/integrations/woocommerce/modules/brands.php`, `inc/integrations/elementor/elements/class-products-brands.php` | reuse | WM | PLANNED | |
| W-22 | Elementor widget library | `inc/integrations/elementor/{class-elementor.php,elements/,controls/,default-elements/,helpers.php,global-maps.php,template-library/}` | reuse wholesale; CT adds its own widgets alongside | WM+CT | PLANNED | 150 Elementor PHP files — the largest design asset in the project |
| W-23 | Admin UI / white label | `inc/admin/`, `inc/modules/white-label.php` | reuse; CT adds one VIRGOL menu entry | WM+CT | PLANNED | no second admin framework |
| W-24 | Design system / typography | `css/`, `fonts/` (12 families), WoodMart CSS vars | extend via CSS custom properties override in child theme | CT | PLANNED | VIRGOL design tokens map onto WoodMart variables rather than replacing them |
| W-25 | Responsive system | WoodMart breakpoints + `inc/modules/mobile-optimization.php` | reuse breakpoints; no parallel breakpoint set | WM+CT | PLANNED | |
| W-26 | RTL | WoodMart `rtl.css` / RTL pipeline | reuse; CT fixes Persian typography | WM+CT | PLANNED | |
| W-27 | Demo importer | `inc/admin/modules/import/` (16 files), `inc/modules/layouts/admin/class-import.php` | extend with 15 VIRGOL demo presets built on its format | CT | PLANNED | must be idempotent and preserve existing customer data (§13) |
| W-28 | Assets pipeline | `js/`, `css/`, `inc/modules/parts-css-files`, lazy-loading | reuse; CT enqueues via WoodMart's dependency handles | WM+CT | PLANNED | |
| W-29 | Hooks/filters surface | theme-wide `apply_filters`/`do_action` | integration surface for CT and CP | WM | PLANNED | to be indexed in Phase C |
| W-30 | `abzarwp/` (8 SourceGuardian files) | `abzarwp/abzarwp-v12/13/14.php`, `update-v12/13/14.php` + 2 loaders | **not used, not patched, not loaded** | – | BLOCKED | third-party billing/updater; bypassing it violates §3 and gains nothing |

## 2. ParsKala 3.9.9 — reference / optional companion

Inventory facts: 1,617 PHP (15 ionCube) · 118 WooCommerce templates · 52 translations · licence file `RTL_License_634adbbc671cf2c4.php`.
Global status: **BLOCKED for source reuse** (`functions.php` encrypted; licence validates domain). Usable only as an installed, licensed, unmodified product.

| # | Subsystem | Original path(s) | Integration method | Target | Status | Notes |
|---|---|---|---|---|---|---|
| P-01 | Theme bootstrap | `functions.php` (ionCube) | use as shipped only | – | BLOCKED | no reading, no editing |
| P-02 | Commerce core | `core.php`, `woocomerce_functions/` | reference for behaviour; not copied | CP | REFERENCE | the part that *is* readable informs parity, not code reuse |
| P-03 | Gateways | `inc/factor-pars/`, gateway integrations | ParsKala's own gateways stay with ParsKala; CP uses WooCommerce gateways | – | REFERENCE | never two payment stacks |
| P-04 | Wallet / mixed payment | `inc/modules/`, wallet surfaces | **CP `Wallet` module** (from VIRGOL 2.0.0) | CP | PLANNED | cannot reuse ParsKala's (encrypted). Feature parity documented from UI + options JSON |
| P-05 | Financial operations / ledger | `inc/modules/` | CP `Wallet` transactions + `Invoicing` | CP | PLANNED | must not double-post to WooCommerce order totals |
| P-06 | OTP / SMS | `inc/auth/auth.php`, `inc/auth/PRK_OTP_Firewall.php`, `inc/PRKSMSApp/*`, `inc/prk-sms/*` | **BLOCKED**; CP `OtpAuth` + `SmsAdapters` implement equivalent | CP | BLOCKED→PLANNED | adapters: kavenegar/IPPanel/etc. via `SmsAdapters` |
| P-07 | Customer accounts | `inc/auth/`, account templates | WooCommerce account + CP `AccountSecurity`, `AddressBook` | CP | PLANNED | |
| P-08 | Orders | `inc/includes/functions-send-order.php` (encrypted) | WooCommerce orders only; CP `CustomerDashboard` reads them | – | BLOCKED | HPOS stays off while ParsKala is installed |
| P-09 | Shipping / delivery | modules + `inc/modules/national-guard/` | WooCommerce shipping zones + CP `PostalLabel` | CP | PLANNED | |
| P-10 | Tracking | `inc/order-track/` | CP `OrderTracking` | CP | PLANNED | |
| P-11 | Discounts / campaigns | modules + options JSON | CP `Campaign` | CP | PLANNED | use WooCommerce coupons as the store |
| P-12 | Loyalty / rewards | modules | CP `Loyalty` | CP | PLANNED | |
| P-13 | Invoices | factor module | CP `Invoicing` + `PostalLabel` | CP | PLANNED | |
| P-14 | Persian localisation | `languages/` (52 files), Jalali dates | reuse **translation files only** (data, not code) | CT/CP | PLANNED | .po/.mo are not encrypted; licence permits internal use |
| P-15 | Admin modules | `inc/codestar-framework/`, module panels | reference for field sets; CP uses its own settings UI | – | REFERENCE | no second options framework |
| P-16 | DB schema | module tables | do **not** create parallel tables; CP owns its own tables with `dbDelta` | CP | PLANNED | migration path documented before any install |
| P-17 | REST / AJAX | `inc/` ajax handlers | CP exposes its own REST namespaces | CP | PLANNED | |
| P-18 | Hooks | readable subset | integration surface for optional bridges | CP | PLANNED | index readable hook names in Phase D |
| P-19 | Demo/options JSON | `theme_package/{home-elementor,options,other-page}/*.json` (9+9+n) | import as design reference for the 15 demos | CT | PLANNED | JSON is data, reusable |
| P-20 | Licence check | `RTL_License_634adbbc671cf2c4.php` | untouched | – | BLOCKED | §3 |

## 3. Elementor 4.4.3 + Pro 4.4.3

| # | Subsystem | Original path(s) | Integration method | Target | Status | Notes |
|---|---|---|---|---|---|---|
| E-01 | Core plugin | `elementor/elementor.php` | install as-is | EL | **VERIFIED** | activated in test WP; `ELEMENTOR_VERSION 4.4.3` |
| E-02 | Pro plugin | `elementor-pro/elementor-pro.php` | install when licensed | EL | **VERIFIED** | activated; `ELEMENTOR_PRO_VERSION 4.4.3`, requires core ≥4.2 |
| E-03 | Widget API | `includes/widgets/`, `includes/base/` | consumed by CT widgets | CT | **VERIFIED** | 156 widget types registered; 13 categories |
| E-04 | VIRGOL widgets on the API | CT `integrations/WidgetRegistrar.php` + `Widgets/{ProductsGrid,CategoryTiles,MotionSlider,BuilderTemplate}.php` | register via `elementor/widgets/register` | CT | **VERIFIED** | `virgol_products_grid`, `virgol_category_tiles`, `virgol_builder_template`, `vgl_motion_slider` all present |
| E-05 | Controls / responsive controls | `includes/controls/` | every CT widget must declare Content+Style+Responsive | CT | PLANNED | acceptance: editor change visibly alters frontend (§10) |
| E-06 | Dynamic tags | `includes/dynamic-tags/` | reuse Pro tags where licensed; CT adds WooCommerce field tags | CT | PLANNED | |
| E-07 | Template documents / Theme Builder | Pro `modules/theme-builder/` | header/footer/single/archive templates | EL | PLANNED | Pro optional; free-Elementor path must still work |
| E-08 | Display conditions | Pro `modules/display-conditions/` | reuse | EL | PLANNED | |
| E-09 | Editor lifecycle / frontend render | `includes/frontend.php`, `core/editor/` | no core edits; CT hooks only | – | PLANNED | |
| E-10 | Pro integrations (forms, popup, Woo widgets) | `modules/` | enable selectively; no duplicate commerce widgets beyond W-22 | EL | PLANNED | dedupe against WoodMart's widget library |

## 4. VIRGOL 2.0.0 — the user's own previous theme

Inventory: 198 files, 136 PHP, **all readable**, GPLv2+, no third-party bundles. Runtime: **boots clean**.
Disposition decides per directive §5 (preserve / reuse / merge / refactor / replace / remove).

| # | Subsystem | Original path | Disposition | Target | Status |
|---|---|---|---|---|---|
| V-01 | Module kernel | `modules/Modules/*.php` (18), `app/Contracts/`, `app/Database/` | **reuse** — becomes VIRGOL Core | CP | **VERIFIED** (§7) |
| V-02 | Wallet | `modules/Modules/Wallet.php` | reuse | CP | **VERIFIED (registered)** (§7) |
| V-03 | OTP auth | `modules/Modules/OtpAuth.php` | reuse | CP | PLANNED |
| V-04 | SMS adapters | `modules/Modules/SmsAdapters.php` | reuse | CP | PLANNED |
| V-05 | Loyalty | `modules/Modules/Loyalty.php` | reuse | CP | PLANNED |
| V-06 | Invoicing | `modules/Modules/Invoicing.php` | reuse | CP | PLANNED |
| V-07 | Campaigns | `modules/Modules/Campaign.php` | reuse | CP | PLANNED |
| V-08 | Orders / tracking | `OrderTracking.php`, `CustomerDashboard.php`, `PostalLabel.php` | reuse | CP | PLANNED |
| V-09 | Account security / addresses | `AccountSecurity.php`, `AddressBook.php` | reuse | CP | PLANNED |
| V-10 | Favourites / price alerts / warranty / bundles | `Favorites.php`, `PriceAlert.php`, `Warranty.php`, `Bundle.php` | reuse, but **defer to WoodMart** where it ships the same feature | CP | PLANNED |
| V-11 | Abandoned cart | `AbandonedCart.php` | reuse | CP | PLANNED |
| V-12 | Iran geo data | `GeoIran.php` | reuse | CP | PLANNED |
| V-13 | Design system / tokens | `app/DesignSystem/DesignSystem.php`, `app/Assets/` | **adapt** — map tokens onto WoodMart CSS variables | CT | PLANNED |
| V-14 | Header/footer builder | `builder/{Kernel,Modules,Render,Schema,Editor,PostType}` (16 PHP) | **retire to competition** — WoodMart owns header/footer building; harvest schema ideas only | archive | PLANNED |
| V-15 | Slider | `slider/` (8 PHP) | **merge** — keep the widget, drop the separate builder shell if WoodMart/Elementor covers it | CT | PLANNED |
| V-16 | Elementor widgets | `integrations/WidgetRegistrar.php`, `Widgets/*` (4) | **reuse** — verified working | CT | **VERIFIED** (E-04) |
| V-17 | WooCommerce overrides | `woocommerce/{content-product,content-single-product,checkout/form-checkout}.php` | **retire** — WoodMart owns these templates | archive | PLANNED |
| V-18 | Admin shell | `app/Admin/` | **adapt** — collapse into one VIRGOL menu inside WoodMart admin | CT | PLANNED |
| V-19 | REST layer | `app/REST/` | reuse | CP | PLANNED |
| V-20 | Persian localisation | `languages/` (2) | reuse | CT/CP | PLANNED |
| V-21 | Docs | `docs/{INSTALL-fa,COMPATIBILITY,DEMO-IMPORTER,TEST-REPORT}.md` | reuse as source material | docs | PLANNED |
| V-22 | `virgol/` 0.1.0 experimental theme (in repo) | `virgol/` (39 PHP) | **preserve, do not extend**; harvest options/admin/i18n ideas; retire to `archive/` | archive | PLANNED |

## 5. Cross-source resolution rules (dedupe)

| Overlapping concern | Owner | Others |
|---|---|---|
| Product card / archive / single product templates | **WoodMart** | VIRGOL 2.0.0 overrides retired (V-17); ParsKala templates only when ParsKala is the active theme |
| Header / footer building | **WoodMart** | VIRGOL `builder/` retired (V-14) |
| Wishlist, compare, quick view, swatches, brands, filters | **WoodMart** | VIRGOL `Favorites`/`PriceAlert` defer when WoodMart feature enabled |
| Settings/options storage | **WoodMart** for storefront settings; **VIRGOL** only for its own module settings | no duplicated keys |
| Wallet / OTP / loyalty / invoices | **VIRGOL Core** | ParsKala's encrypted equivalents never re-implemented from stolen source; parity by behaviour |
| Orders storage | **WooCommerce** (legacy storage while ParsKala present) | no parallel ledger tables |
| Elementor widget library | **WoodMart's** as the base, **VIRGOL's 4** as additions | no third builder |
| Demo content | **VIRGOL** presets on **WoodMart's** importer format | ParsKala JSON as design reference only |

## 6. Honest scoreboard

**Verified in a real WordPress (WP 7.2 / PHP 8.3 / SQLite):** Elementor + Pro activation, 156 widget types, VIRGOL's 4 Elementor widgets registered, VIRGOL 2.0.0 clean frontend render (39,029 B), WoodMart boot failure with its exact cause, and — see §7 — the VIRGOL Core plugin registering 17 modules under a foreign theme.

**Integrated in the strict sense:** VIRGOL Core's module layer (V-01…V-12) is now real code in a real plugin, activated and observed. Everything else is still `PLANNED`, because the foundation it attaches to (WoodMart) cannot boot until the official package + `woodmart-core` arrive, and WoodMart's WooCommerce layer needs WooCommerce, which is not in the upload and not reachable from this sandbox.

**No module behaviour is claimed:** the 17 modules are *registered*, not exercised. Functional verification needs WooCommerce (orders, checkout, coupons, refunds) and is Phase D/I work.

## 7. Progress log

### 2026-12-19 — VIRGOL Core extracted from VIRGOL 2.0.0 into a standalone plugin

| Item | Detail |
|---|---|
| Artifact | `virgol-core/` in this repository (71 PHP: `app/` 46, `modules/` 25) |
| Provenance | copied verbatim from VIRGOL 2.0.0 `app/` + `modules/` (`modules/Modules/*.php`, `modules/Kernel.php`, `modules/Autoloader.php`, `modules/{Data,Support}`); business logic untouched |
| Added | `virgol-core.php` bootstrap (constants, autoloaders, `virgol()` accessor, boot order), `languages/virgol-core-fa_IR.{po,mo}` carried from the theme |
| Adaptation 1 | boot moved from `plugins_loaded` to `init` (0 → Core, 1 → module kernel) because WP 6.7+ flags translation use before `init`; the notice was real, not muted |
| Adaptation 2 | ownership decided by inspecting the active theme (`get_template_directory().'/app/Kernel.php'`) rather than a constant, because plugins load before themes and constant-guarding produced "already defined" warnings on every request |
| Verified A | theme `virgol2` active + plugin active → **0 errors**, 45,993 B, plugin inert, theme owns Core |
| Verified B | stock theme active + plugin active → **0 errors**, 90,479 B, `virgol()` resolves, **17 modules registered** (`otp-auth`, `geo-iran`, `address-book`, `invoicing`, `postal-label`, `order-tracking`, `wallet`, `loyalty`, `search-engine`, `customer-dashboard`, `warranty`, `favorites`, `account-security`, `campaign`, `abandoned-cart`, `price-alert`, `bundle`), 1 admin menu entry (`VIRGOL`) |
| Not verified | module behaviour (needs WooCommerce), migrations/`dbDelta` on a real order table, HPOS interaction |
| Consequence | the commerce layer is no longer trapped inside a theme — it survives theme changes, which is a precondition for attaching it to WoodMart later |
