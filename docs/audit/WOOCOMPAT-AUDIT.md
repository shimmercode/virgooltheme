# WOOCOMMERCE COMPATIBILITY AUDIT

> Directive §2. Audits `virgol/inc/Compat/WooStubs.php` and every affected namespaced call site.

## 1. Why the shim exists

VIRGOL is WooCommerce-first, but a theme must not fatal when WooCommerce is inactive. The theme's namespaced classes call the global WooCommerce API directly; inside a namespace an undefined global function is a **fatal error**, not a warning. Observed before the fix:

```
PHP Fatal error: Call to undefined function VIRGOL_Child\Design\is_shop()
  in inc/Design/FrontendAssets.php:196
```

That fatal replaced the entire HTTP response — the site was dead, not degraded.

## 2. Call-site census (namespaced files, unqualified WooCommerce functions)

| Function | Call sites | Notes |
|---|---:|---|
| `WC()` | 22 | object accessor — **not** shimmed (see §5) |
| `wc_get_product` | 21 | shimmed → `false` |
| `is_shop` | 9 | shimmed → `false` |
| `is_product` | 8 | shimmed → `false` |
| `is_account_page` | 8 | shimmed → `false` |
| `is_product_taxonomy` | 7 | shimmed → `false` |
| `is_checkout` | 7 | shimmed → `false` |
| `wc_get_account_endpoint_url` | 6 | shimmed → `home_url('/')` |
| `is_cart` | 6 | shimmed → `false` |
| `wc_get_products` | 4 | shimmed → `[]` |
| `wc_get_cart_url` | 2 | shimmed → `home_url('/')` |
| `is_woocommerce` | 1 | shimmed → `false` |
| **Total** | **101 across 28 files** | 11 predicates + 8 getters/templates + 7 helpers shimmed |

Full shim list in `virgol/inc/Compat/WooStubs.php`: predicates (`is_shop`, `is_product`, `is_product_taxonomy`, `is_product_category`, `is_product_tag`, `is_cart`, `is_checkout`, `is_account_page`, `is_woocommerce`, `is_wc_endpoint_url`), getters (`wc_get_product`, `wc_get_products`, `wc_get_page_id`, `wc_price`), URL helpers (`wc_get_cart_url`, `wc_get_checkout_url`, `wc_get_account_endpoint_url`), template/render helpers (`wc_get_template`, `wc_get_template_part`, `wc_print_notices`, `wc_add_notice`).

## 3. Shadowing test (the critical property)

A `mu-plugin` fixture defined `is_shop()`, `is_product()`, `wc_get_product()`, `wc_get_cart_url()` before the theme loaded, then a probe called them:

| Call | Result | Interpretation |
|---|---|---|
| `is_shop()` | `true` (fixture value) | theme saw the fixture's implementation |
| `wc_get_product(1)` | `'WC_SIM_PRODUCT'` | **shim did not shadow it** |
| `wc_get_cart_url()` | `https://example.test/cart/` | shim did not shadow it |

Every shim is wrapped in `if ( ! function_exists( … ) )`, so when WooCommerce (or any provider) defines the function first, the shim is skipped. WooCommerce loads from `plugins/` before themes, so the real API always wins.

## 4. Defect found by this audit and fixed

With a shop-like page detected, WordPress emitted:

```
WP_Styles::add was called incorrectly. The style with the handle "virgol-shop"
was enqueued with dependencies that are not registered: virgol-woo
```

- Cause: `inc/Shop/ArchiveLayout.php` declared `array('virgol-woo')` as a dependency, but `virgol-woo` was only *enqueued* inside a narrower WC-page condition in `inc/Design/FrontendAssets.php`, so the handle could be absent.
- Fix 1 (`FrontendAssets`): register `virgol-woo` whenever the file exists (so Elementor's `get_style_depends()` and other dependents can always resolve it), enqueue only on Woo surfaces.
- Fix 2 (`ArchiveLayout`): `wp_style_is('virgol-woo','registered') ? array('virgol-woo') : array('virgol-chrome')` — a theme must never declare an unregistered dependency.
- Re-verified: home render with the shop path active → 0 errors.

## 5. Remaining risk: `WC()` (22 call sites)

`WC()` is deliberately **not** shimmed. Declaring a fake `WC()` would hand business code an object that answers every call with `null`, and methods doing `WC()->cart->get_cart()` would then raise warnings or silently compute wrong totals — exactly the "misleading commercial data" the directive forbids.

Current behaviour without WooCommerce: those call sites are only reached from code paths guarded by WooCommerce page detection, which the predicates now return `false` for. This is verified for the render paths tested (home, search, 404), **not** exhaustively: a WooCommerce-specific template or AJAX handler that calls `WC()->…` unconditionally would still fatal, and that will only surface in a real WooCommerce install.

## 6. Scenario matrix

| Scenario | Status |
|---|---|
| WordPress without WooCommerce | **tested** — renders, 0 errors |
| WordPress with a WC-like layer present | **tested via fixture** — shims defer |
| WooCommerce activated after the theme was installed | **not tested** (no WooCommerce) |
| WooCommerce deactivated after being active | **not tested** — the shim path is identical to scenario 1, but stale cart/session state is untested |
| Admin / AJAX / REST paths without WooCommerce | partially: admin menu and REST registration load; individual AJAX handlers unexercised |

## 7. Recommendation

Keep the shim layer. When WooCommerce becomes installable (G-7/G-9), run the scenario matrix in §6 completely and then move the remaining `WC()` sites behind explicit `function_exists('WC')` guards where they are reachable without a Woo page.
