# CURRENT STATUS

Updated: 2026-12-19 · Branch `arena/72f399f0-virgoltheme` · milestone 23

## One-line state

VIRGOL is an **independent theme** (`virgol/`, VIRGOL 2.0.0) on WordPress 7.2 / PHP 8.3 with a
**real WooCommerce 11.4.1** and **Elementor 4.4.3 + Pro 4.4.3**: 19 modules, 5 Elementor
widgets, and a **30-step regression gate** (`tests/regression.sh` → **38 checks, 0 failed**).
The storefront is real end to end — cards, archive with AJAX facets (brands, rating,
price, attributes, stock, sale) that combine, live in the URL and survive refresh/back,
single product page with sticky buy bar, cart page and drawer, quick view, wishlist/compare —
and Elementor Pro product templates can now replace the product page without losing the
theme's features. Not claimed: browser verification (no browser binaries), responsive/RTL
behaviour, and the 14 remaining demos.

## Shipped units (each gated end-to-end, committed and pushed)

| Unit | What is real now | Gate step |
|---|---|---|
| Quick view | REST payload, variation choice, real cart add, dialog lifecycle | `[27]` |
| Wishlist / compare | Durable lists, compare cap, guest storage, public `/compare` and `/cards` | `[28]` |
| Advanced shop filters | Brand/rating facets, combining filters, URL state + history, per-facet clears, chips, empty recovery | `[29]` |
| Elementor product templates | Conditions (category + specific product), Pro widgets on real data, VIRGOL dynamic tag, benefits widget, sticky bar inside templates, native fallback | `[30]` |

The `tests/harness/bootstrap.sh` script rebuilds the disposable verification environment
(WordPress, WooCommerce, Elementor + Pro, SQLite, the theme, fixtures) in one command.

## Phase scoreboard (strict statuses: Audited · Designed · Implemented · Integrated · Runtime Tested · Browser Verified · Accepted)

| Phase | Subject | Status |
|---|---|---|
| 01 | Environment & repository discovery | **Implemented** (`docs/project/ENVIRONMENT-INVENTORY.md`, `REPOSITORY-INVENTORY.md`, `INITIAL-PROJECT-STATE.md`) |
| 02 | Source archive validation | **Implemented** (`docs/source/SOURCE-ARCHIVE-REPORT.md`) — five archives intact + checksummed |
| 03 | Licensing & usage review | **Implemented** (`docs/source/SOURCE-USAGE-AND-LICENSE-MATRIX.md`) |
| 04 | WoodMart deep audit | Audited at inventory level only; subsystem paths mapped, dependency graph partial |
| 05 | ParsKala functional audit | Audited at accessibility level (15 encrypted files identified); readable map partial |
| 06 | Existing VIRGOL audit | **Audited**; module matrix + debt list pending |
| 07 | Elementor API audit | Partially audited (widget API verified at runtime; controls/dynamic tags pending) |
| 08 | Source→VIRGOL integration matrix | Drafted (`docs/integration/SOURCE-INTEGRATION-MATRIX.md`), needs rewrite for ADR-0002 |
| 09 | Final architecture | **Designed** (`docs/architecture/ARCHITECTURE-DECISIONS.md` ADR-0002) |
| 10 | Bootstrap & core kernel | **Runtime Tested** — independent theme boots; WC shims fix verified |
| 11 | Module system | Runtime Tested (19 modules register; toggling untested) |
| 12 | Database & migration | Implemented in source (`app/Database/`, `Migrator`), untested on a real upgrade |
| 13 | Settings engine | Exists in source (`SettingsStore`, `SettingsSchema`); admin screens not browser-verified |
| 14 | Design system | Exists in source; tokens emitted on frontend; not Browser Verified |
| 15–17 | Header/footer/mega menu builders | Present in source (`builder/`), not yet exercised |
| 18–24 | Product/shop/search/brands | **Partially Runtime Tested against real WooCommerce 11.4.1.** Foundation layer verified end-to-end (`app/Commerce/`: product, query, variation, cart, customer, lifecycle — 66 assertions). The existing front-end (`inc/Shop/`, card renderer, archive) is still the pre-verification implementation; rebuilding it on the adapters is the current workstream (P2–P6) |
| 25–31 | Commerce modules (wallet, OTP, CRM, shipping, campaigns, intelligence, reporting) | Registered, not functionally verified |
| 32–33 | Elementor widgets & Theme Builder | 4/4 now have Content + Style controls; 2/4 have per-device layout consumed by render; Theme Builder integration not started |
| 34–37 | Demos, admin centre, localisation, motion | Not started |
| 38–40 | Performance/security, full QA, release | Not started |

## Store integration (milestone 16)

| Item | State |
|---|---|
| WooCommerce in the test tree | 11.4.1, active, 23 `wc_*` tables, `WC()->cart` available |
| Adapter layer | `WooStatus`, `ProductAdapter`, `QueryAdapter`, `VariationAdapter`, `CartAdapter`, `CustomerAdapter`, `Integration` |
| Verified with the real plugin | prices/discounts, ratings from real reviews, stock, categories, variable products and swatches, category/price/attribute/search/on-sale queries, cart add/update/remove with WooCommerce totals, HPOS-safe order reads, template wrappers |
| Missing plugin | every adapter returns empty or refuses; no fabricated product/price/total; admin notice is informational only |
| Plugin activation while the theme is active | succeeds — the theme's shims no longer pre-empt WooCommerce's global functions |
| Not yet done | store *front end* on the adapters (card, archive, filters, product page, cart/drawer, fragments), Elementor commerce widgets, demo content for 14 identities |

## Verified evidence (runtime, not static)

| Check | Result |
|---|---|
| Theme activation, independent | `parent required: no — independent` |
| Home render | 45,533 B, 0 errors |
| Search render | 44,211 B, 0 errors |
| 404 render | 43,984 B, 0 errors |
| PHP notices/fatals | 0 |
| Modules registered | 19 |
| Elementor widget types / VIRGOL widgets | 156 / 4 |
| Plugin/theme coexistence | clean, plugin inert |
| Installable package rebuilt from `virgol/` | `dist/virgol-theme.zip`, 271 files, 1.6 MB, SHA256 `559a7a5cfba6bb220a76fd638b5d92317cac665eba46d50bd89af004fd9d31b7` |
| Package installs from a clean extraction | fresh theme dir, home 45,577 B, 0 errors |
| Regression gate `tests/regression.sh` | **24/24 PASS** (PHP syntax, identity, modules, rendering, settings, admin, design effect, module gating, header/footer settings, core guard, header builder, footer builder, card engine, mega menu, token ratchet, demo library, real WooCommerce integration, graceful absence + activation coexistence) |
| WooCommerce-less safety | 101 unqualified WC calls shimmed across 28 files; shadowing test proves shims defer to WooCommerce |
| Elementor widgets | control surfaces 7→21, 3→10, 2→5, 1→4 (ProductsGrid, CategoryTiles, MotionSlider, BuilderTemplate); all verified registered |

## Known defects

1. `WC()`-dependent call sites (22 in 10 namespaced files) remain unexercised without WooCommerce; they will only be proven in a real shop install.
2. Theme declares "no mandatory plugin" but its shop templates assume WooCommerce; the shim layer degrades gracefully, it does not provide commerce.
3. Harness markers (`hasHeader`, `hasTokens`, …) were written for the 0.1.0 theme and report `false` for the 2.0.0 codebase; the checks need re-baselining before they can gate anything.

## Blockers (owner action)

See `docs/project/BLOCKERS.md`: G-1 `woodmart-core`, G-2 official WoodMart build, G-3 WooCommerce, G-5 repository still public.

## Latest (Milestone 7)

Gate **12/12**. Fixed: administrator lockout on upgraded installs (capability now
honoured via `can_manage()` + `admin_init` re-grant), destructive settings reset on
invalid input (rejected write is a no-op), and disabled modules still exposing REST
routes/shortcodes (single gated wiring table, default-on when the option is absent).

Next executable tasks: header/footer builder render + admin editing proof, mega-menu
behaviour, product-card token coverage, demo manifest scaffold, and a duplicate-Core
guard for the installer (theme `app/` vs the legacy `virgol-core` plugin).

## Milestone 8

The header/footer now has real options (lockup for the Theme Options framework):
announcement bar on/off + text, header search on/off, sticky header. All four are
consumed by the chrome renderer and proven on real front-end requests. The schema
grew to 28 fields. Gate **13/13**.

Next executable tasks: footer column/link options, mega-menu column settings,
product-card token coverage, demo manifest scaffold, duplicate-Core guard.

## Milestone 9

Duplicate Core protection is complete and proven across five scenarios: theme only,
theme + legacy plugin, resolution action, theme update with plugin present, clean
install. Migration path documented in `docs/audit/CORE-OWNERSHIP.md`. Gate **14/14**.

Next: Header Builder (multiple configurations, components, conditions), then Footer
Builder, Mega Menu, Product Card Engine.

## Milestones 10–11

Header Builder and Footer Builder are implemented end to end: multiple persisted
layouts, component/column management, display conditions and priority, styling via
scoped custom properties, per-device visibility, sticky/transparent, newsletter
integration point, and a guaranteed built-in fallback. Both have admin screens with
nonce + capability protection. A real matching bug (`all` never matched a concrete
context) was found and fixed while testing.

Gate **16/16**. Next: Mega Menu engine, Product Card Engine, token coverage.

## Milestone 12

Product Card Engine extended with hover image, discount chip, colour/size swatches,
Quick View (REST + dialog), wishlist and compare entry points, 13 visibility flags
and three layout variants. Verified as a unit contract only — WooCommerce is absent,
so no store integration claim is made. Gate **17/17**.

Next: Mega Menu engine (multi-column, nested, keyboard/ARIA), token coverage audit,
demo importer architecture.

## Milestone 13

Mega Menu engine complete: native WP menus with item meta (columns, icon, badge,
featured product, banner), panel + nested submenu markup, ARIA toggles, keyboard
and accordion JS, RTL-safe CSS. Gate **18/18** with a deterministic start state
(builders reset at the start of the run).

Next: design-token coverage ratchet, demo importer architecture.

## Milestone 14

Design-token coverage is now enforced instead of aspirational: 20 new semantic
tokens, 10 deliberate conversions, a per-file ratchet baseline and a fallback
completeness check. The ratchet immediately found 15 tokens used without a
fallback definition. Test taxonomy documented
(`docs/project/TEST-TAXONOMY.md`), including what each level may claim and the
pre-release manual checklist. Gate **19/19**.

Next: demo importer architecture + first genuinely distinct demo (content, menus,
header/footer layouts, shop and product page), then the remaining demos.

## Milestone 15

Demo architecture is implemented and verified: manifest validation, design identity,
header/footer layouts, navigation and pages import, honest WooCommerce skip, and
idempotent re-import. **One demo is complete** (`virgol-classic`); 14 further
identities are documented briefs and are not counted. Gate **20/20**.

Next executable tasks: build out demos 2–15 against the proven importer, browser
verification pass (blocked here), WooCommerce integration verification (blocked
here), shop/category layout work, AJAX cart.
