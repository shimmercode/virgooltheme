# VIRGOL test harness

The gate (`tests/regression.sh`) runs real PHP against a real WordPress install. Nothing
in this directory is shipped in the theme zip.

## What the environment is

| Piece | Version | Source |
|-------|---------|--------|
| WordPress | 7.2 | `codeload.github.com/WordPress/WordPress` tag `7.2` |
| Database | SQLite | `sqlite-database-integration` drop-in (`wp-content/db.php`) |
| WooCommerce | 11.4.1 | `codeload.github.com/woocommerce/woocommerce` tag `11.4.1`, `plugins/woocommerce` |
| Elementor | 4.4.3 | `elementor.4.4.3.zip` in the repository root |
| Elementor Pro | 4.4.3 | `elementor-pro-4.4.3-fa.zip` in the repository root |
| PHP | 8.3 (WASM) | `@php-wasm/node` (npm) |
| VIRGOL theme | this repository | `virgol/` |
| VIRGOL Core | this repository | `virgol-core/` (inert while the theme owns `app/`) |

`/tmp/wp` is the WordPress tree, `/tmp/harness` the runner (`php.mjs`, `render.mjs`), and
`/tmp/runtime` a directory whose `node_modules` resolves `@php-wasm/node`.

## Rebuilding it

```bash
# 1. WordPress + WooCommerce + sqlite drop-in (from the tags above)
#    wp-content/plugins/woocommerce  <- plugins/woocommerce of the tag
#    wp-content/db.php               <- sqlite-database-integration/db.copy
#    wp-config.php                   <- DB_* constants, WP_DEBUG on

# 2. WooCommerce source-build shims — the tag ships no `vendor/`, no Action Scheduler
#    and no react-admin build output:
cp -r tests/harness/environment/woocommerce-vendor/.   /tmp/wp/wp-content/plugins/woocommerce/vendor/
cp    tests/harness/environment/woocommerce-packages/action-scheduler.php \
      /tmp/wp/wp-content/plugins/woocommerce/packages/action-scheduler/action-scheduler.php
cp    tests/harness/environment/woocommerce-includes/react-admin/feature-config.php \
      /tmp/wp/wp-content/plugins/woocommerce/includes/react-admin/feature-config.php
cp    tests/harness/environment/mu-plugins/*.php       /tmp/wp/wp-content/mu-plugins/

# 3. Elementor + Pro
unzip -q elementor.4.4.3.zip -d /tmp/wp/wp-content/plugins
unzip -q elementor-pro-4.4.3-fa.zip -d /tmp/wp/wp-content/plugins

# 4. Theme + plugin
cp -r virgol /tmp/wp/wp-content/themes/virgol
cp -r virgol-core /tmp/wp/wp-content/plugins/virgol-core

# 5. Boot it
node /tmp/harness/php.mjs scripts/install.php          # wp_install()
node /tmp/harness/php.mjs scripts/setup_plugins.php    # activate core/WooCommerce/Elementor
node /tmp/harness/php.mjs scripts/setup_wc_install.php # WC_Install::install() -> 23 tables, pages
node /tmp/harness/php.mjs scripts/activate.php         # theme, menu, sample content
node /tmp/harness/php.mjs scripts/wc_seed.php          # product fixtures

bash tests/regression.sh
```

## Honesty notes about the shims

The GitHub source tag is not a release build. Everything the release `vendor/` tree would
provide is replaced by a **small, readable stand-in** in
`tests/harness/environment/`:

- `autoload_packages.php` — PSR-4 map for `src/` and `includes/rest-api/`.
- `wc-test-shims.php` — `Automattic\Jetpack\Constants` and `Connection\Manager`,
  `Automattic\Jetpack\Config`. The WP.com connection answers "not connected"; nothing
  pretends to be connected.
- `block-scanner-shim.php` — a **real** parser for block delimiters (WooCommerce's
  release build bundles `automattic/block-scanner`).
- `action-scheduler.php` — implements the documented `as_*` API over an option. Queued
  actions are recorded and **never executed**: the harness makes no claim that background
  jobs run.
- `feature-config.php` — empty WooCommerce Admin feature flags.
- Blueprint is switched off through WooCommerce's own option
  (`woocommerce_feature_blueprint_enabled`), because the tag ships no `blueprint` package.

Consequences that must be stated in any report: no Action Scheduler execution, no WP.com
connection, no WooCommerce Admin JS build. The storefront paths the theme touches (products,
cart, checkout markup, filters, fragments) are real WooCommerce code.

## Known Elementor limitation in this environment

In this build, any widget rendered through Elementor's `the_content` path loses its `div`
and `span` wrappers and every `class` attribute — VIRGOL widgets and Elementor's own
widgets alike (reproduced with the core Text Editor widget on a stock theme). Widget
output is therefore asserted through Elementor's own renderer (`render_content()`), and
page-level markup is only asserted where it survives (Elementor Pro theme-builder
templates). See `docs/project/BLOCKERS.md`.
