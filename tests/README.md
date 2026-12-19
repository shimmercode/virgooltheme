# Verification harness

These scripts execute the theme inside a **real WordPress installation** without
needing PHP installed on the host: PHP 8.3 runs via PHP-WASM under Node, and the
database is SQLite through the official WordPress drop-in.

## What you need

- Node.js 20+ (tested on 22)
- `@php-wasm/node@3.1.71` installed in a scratch directory
- A WordPress tree (tested with 7.2) at `/tmp/wp`, installable from
  `https://codeload.github.com/WordPress/WordPress/tar.gz/refs/tags/7.2`
- `WordPress/sqlite-database-integration` v2.1.16 copied to
  `wp-content/plugins/sqlite-database-integration` with `db.copy` copied to
  `wp-content/db.php`, plus a `wp-config.php` defining `DB_DIR` and `DB_FILE`
- The theme copied to `/tmp/wp/wp-content/themes/virgol`

## Mounts

`php.mjs` mounts:

| Host path | Mount | Purpose |
|---|---|---|
| `/tmp/wp` | `/wp` | WordPress installation |
| `/tmp/harness` | `/h` | scripts + `request.txt` |
| `./virgol` (repo) | `/theme` | the live theme under test |

## Scripts

| Script | Purpose |
|---|---|
| `scripts/lint.php` | Parse every theme PHP file, verify namespace/class/path consistency |
| `scripts/install.php` | Install WordPress on the SQLite drop-in (idempotent) |
| `scripts/activate.php` | Activate the theme, create a menu + demo content |
| `scripts/assign_menu.php` | Assign menu locations through theme mods (as the admin UI does) |
| `scripts/front.php` | Render one request (URI read from `request.txt`) and write HTML + a JSON assertion summary to `/wp/render` |
| `render.mjs` | Run `front.php` for several URIs, one PHP process each |
| `scripts/options_test.php` | 13 assertions on settings validation, persistence and token output |
| `scripts/admin_test.php` | Render the admin control centre tabs and assert controls/status rows |
| `scripts/nav_test.php` | Inspect nav menu registration, locations and `wp_nav_menu` output |
| `scripts/rtl_on.php` / `rtl_off.php` | Toggle a Persian locale for RTL checks |
| `scripts/mo_build.php` | Build a minimal `.mo` file (no gettext tools needed) |

## Running

```bash
node tests/harness/php.mjs scripts/lint.php
node tests/harness/php.mjs scripts/options_test.php
node tests/harness/php.mjs scripts/admin_test.php
node tests/harness/render.mjs "/" "/hello-virgol/" "/about-virgol/" "/?s=virgol" "/?p=999999"
```

Expected: `LINT OK`, `OPTIONS TESTS OK`, `ADMIN TESTS OK`, and `errors: []`
with `hasBaseCss/hasJs/hasTokens: true` for every rendered URI.

## Known limits of this harness

- No browser: layout, responsive behaviour and JavaScript are not exercised.
- WooCommerce and Elementor cannot be installed from the sandbox's allowlisted
  network, so their integrations are not runtime tested here.
- RTL is simulated through WordPress' `locale` filter and
  `$wp_locale->text_direction`, because fa_IR translation files are not
  downloadable in this environment.
