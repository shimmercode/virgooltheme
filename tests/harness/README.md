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
bash tests/harness/bootstrap.sh            # idempotent
bash tests/harness/bootstrap.sh --reset    # drop the SQLite database, reinstall WordPress
```

The script performs the steps below; `/tmp` is disposable, so re-run it whenever the
sandbox has been recycled.

1. WordPress + WooCommerce + sqlite drop-in (from the tags above)
   - `wp-content/plugins/woocommerce` <- `plugins/woocommerce` of the tag
   - `wp-content/db.php` <- `sqlite-database-integration/db.copy`, plugin copied alongside
   - `wp-config.php` <- DB_* constants, WP_DEBUG on
2. WooCommerce source-build shims — the tag ships no `vendor/`, no Action Scheduler and no
   react-admin build output:
   `cp -r tests/harness/environment/woocommerce-vendor/.  $WP/wp-content/plugins/woocommerce/vendor/`
3. Elementor + Pro from the zips in the repository root.
4. `virgol/` as the theme, `virgol-core/` as a plugin.
5. Boot order: `install.php` -> `setup_plugins.php` -> `setup_wc_install.php` -> `activate.php` -> `wc_seed.php`.

Two environment facts worth knowing:

- `wp-content/render/` is created by `scripts/front.php` on demand; a missing directory
  used to make renders write nothing while still printing a byte count.
- `/tmp/harness/node_modules` must exist as a symlink to `/tmp/runtime/node_modules`,
  because ESM resolves bare imports relative to the importing file, not the cwd.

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

## Elementor's `the_content` render path (B-005, resolved)

An earlier session recorded that widgets rendered through Elementor's `the_content`
path lost their `div`/`span` wrappers and class attributes. That no longer reproduces:

- fixture pages must be flagged `_elementor_edit_mode = builder`; without it Elementor
  never renders the page at all, which looks like "markup disappeared" while being no
  render at all;
- with the flag set, `/vlg-el-text/` (an Elementor Text Editor widget holding
  `<div class="vgl-wrap"><span class="vgl-in">hello editor</span></div>`) renders that
  exact wrapper and both class attributes on the real front end.

`tests/probes/elementor_commerce.php` asserts this on every gate run, and the product
template probe asserts the Elementor Pro path the same way — from rendered pages, never
from `render_content()`.
