# DEPENDENCY MAP

Audited/updated: 2026-12-19
Scope: what VIRGOL depends on at runtime, what the build sandbox provides, and which integrations are therefore verifiable.

---

## 1. Runtime dependencies of the theme

| Dependency | Required? | Version gate | Behaviour when missing |
|---|---|---|---|
| WordPress | Yes | 6.4+ (tested 7.2) | — |
| PHP | Yes | 7.4+ (checked by `Virgol\Core\Compat::php_ok()`) | Admin notice, theme code not loaded |
| WooCommerce | Optional | any; HPOS detected, not required | `Virgol\Woo\Integration` returns early: no shop hooks, no cart/account icons, no wishlist, no AJAX endpoints. Theme renders as a content site |
| Elementor | Optional | any (`elementor/loaded` or `\Elementor\Plugin`) | `Virgol\Elementor\Integration` registers nothing; theme templates render normally |
| Elementor Pro | Optional | detected only | No theme feature depends on it; nothing is registered for it |

### Dependency graph (module level)

```
functions.php
└── Core\Bootstrap (singleton)
    ├── Container ── Options\Options ── Options\Schema   (single source of truth)
    ├── after_setup_theme → theme supports, menus, image sizes, editor palette
    └── init → Core\Modules::classes()
        ├── Support\Assets      → assets/css, assets/js (conditional, filemtime versioning)
        ├── Design\Styles       → Container['tokens'] = Design\Tokens → inline CSS vars
        ├── Builder\Layout      → Container['builder'] = Builder\Builder → Elements
        ├── Admin\Panel         → Options\Options + Options\Schema (Settings API)
        ├── Woo\Integration     → Container['woo.cards'] = Woo\ProductCard
        │     ├── Woo\Archive   (shop toolbar, loop class)
        │     └── Woo\Ajax      (fragments, quick view, wishlist)
        ├── Elementor\Integration → Widgets\{BaseWidget,Products,SectionTitle}
        └── Setup\Optimizations (head hygiene, theme-color)
```

Coupling rules enforced in code: `Woo\*` and `Elementor\*` are the only modules that may touch plugin APIs, and both are gated by `Compat`. Templates never call plugin classes directly.

## 2. Build-time dependencies

None. The theme ships plain PHP, CSS and ES5-compatible JavaScript — no bundler, no compiler, no `node_modules` required to install or run it. `tools/build-zip.sh` uses only `zip`, `sha256sum` and `awk`.

## 3. Assets bundled in the package

| Asset | Licence | Notes |
|---|---|---|
| `assets/fonts/Vazirmatn-{Regular,Medium,SemiBold,Bold}.woff2` | SIL OFL 1.1 | ~50 KB each; preloaded when the Persian preset is active |
| `assets/fonts/OFL.txt` | SIL OFL 1.1 | licence text |
| Inline SVG icons | authored for VIRGOL | no icon font, no external request |
| `assets/css/*`, `assets/js/virgol.js` | GPLv2+ | no third-party libraries |

Deliberately excluded: GSAP (licence does not cover paid end products), Swiper, IRANSans, Elementor Pro, WoodMart/ParsKala assets. See `THIRD-PARTY-NOTICES.md`.

## 4. External service dependencies

None at runtime. No licence server, no telemetry, no remote asset host, no vendor update endpoint. This is a deliberate difference from both source product families (whose updates, translation packs and image optimisation are licence-gated vendor services).

## 5. Verification environment (sandbox) — what is and is not possible

| Capability | Status | Impact |
|---|---|---|
| PHP CLI | **absent** in the OS | overcome with PHP-WASM (`@php-wasm/node` 3.1.71, PHP 8.3.37) driven by `tests/harness/php.mjs` |
| MySQL | **absent** | overcome with the official WordPress `sqlite-database-integration` drop-in (v2.1.16) |
| WordPress core | obtainable from `github.com/WordPress/WordPress` tag `7.2` | **real install executed** |
| WooCommerce installable build | **unobtainable**: wordpress.org/downloads.wordpress.org are not on the network allowlist, and GitHub release assets redirect to a blocked host. Source tags contain no `vendor/` and no built JS/CSS, so they cannot be activated | WooCommerce integration is implemented + statically verified, **not runtime tested** |
| Elementor installable build | same restriction | Elementor integration implemented, **not runtime tested** |
| `action-scheduler`, WP-CLI, Composer | absent | not required by this build |

Harness location: `tests/harness/` (see `tests/README.md`). It mounts the live theme directory into PHP-WASM, so tests always run against the working tree.

## 6. WordPress APIs the theme relies on

`add_theme_support`, `register_nav_menus`, `register_sidebar`, `body_class`, `wp_enqueue_*`, `wp_add_inline_style`, `wp_script_add_data('strategy','defer')`, `Settings API` (`register_setting`/`settings_fields`), `wp_nav_menu`, `the_posts_pagination`, `get_template_part`, `check_ajax_referer`, `wp_send_json_*`, `wp_unique_id`, `sanitize_hex_color`, `wp_strip_all_tags`, `wp_kses_post`, `get_privacy_policy_url`.

WooCommerce APIs (guarded): `WC()`, `wc_get_product`, `wc_get_page_permalink`, `woocommerce_mini_cart`, `woocommerce_template_loop_add_to_cart`, `woocommerce_result_count`, `woocommerce_catalog_ordering`, `woocommerce_add_to_cart_fragments`, `wc_get_rating_html`, `wc_get_product_ids_on_sale`, `loop_shop_columns`, `loop_shop_per_page`.

Elementor APIs (guarded): `elementor/elements/categories_registered`, `elementor/widgets/register`, `Elementor\Widget_Base`, `Controls_Manager`, `Group_Control_{Typography,Border,Box_Shadow}`.

## 7. Forward-compatibility notes

- HPOS: detected through `OrderUtil::custom_orders_table_usage_is_enabled()`; the theme performs no direct postmeta order queries, so it is HPOS-neutral.
- Block themes / Site Editor: VIRGOL is a classic theme with `editor-styles` support; full `theme.json` adoption is a planned Phase 7 item.
- Elementor 4.x renamed nothing the theme uses; widget registration uses the 3.5+ `elementor/widgets/register` hook, which remains valid.

**Status: Audited.**
