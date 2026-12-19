# ENVIRONMENT INVENTORY

> Phase 01 deliverable. Every value below was measured in this sandbox on 2026-12-19.

## 1. Runtimes

| Tool | Version | Notes |
|---|---|---|
| Node.js | v22.22.3 | drives the PHP harness and tooling |
| PHP | 8.3.37, **via php-wasm** | no system PHP binary; PHP runs inside Node (`tests/harness/php.mjs`) |
| Git | 2.39.5 | branch `arena/72f399f0-virgooltheme` |
| WordPress | 7.2 | at `/tmp/wp` |
| Database | **SQLite** (`wp-content/database/virgol.sqlite`, `db.php` drop-in) | no MySQL/MariaDB available |
| Playwright | CLI 1.66.1 present | **no browser binaries**; `npx playwright install` needs the blocked CDN |
| `gh` CLI | authenticated as `shimmercode` via `GH_TOKEN` | repo admin split: push works, visibility change returns 403 |

## 2. Network egress (hard allowlist)

Reachable: `github.com`, `codeload.github.com`, `api.github.com`, `registry.npmjs.org`, `pypi.org`, `files.pythonhosted.org`.

**Blocked** (verified by failed probes or by policy): `wordpress.org` (so no plugin/theme downloads, no WooCommerce install), `packagist.org` (no Composer), CDNs for SourceGuardian/ionCube loaders, Google Fonts, image hosts.

Consequences: WooCommerce cannot be installed here; Elementor/Pro are available only because they were uploaded; demo imagery must be generated locally or shipped, not fetched.

## 3. WordPress test environment

Path `/tmp/wp`. Active plugins: **Elementor 4.4.3**, **Elementor Pro 4.4.3**, **VIRGOL Core** (`virgol-core`). Themes installed for testing: `virgol` (current, VIRGOL 2.0.0), `virgol2` (same code, comparison copy), `woodmart` (fails to boot), `ipsum` (stock theme used to test plugin ownership). WooCommerce: **absent**.

Harness commands:

```
node tests/harness/php.mjs scripts/<script>.php     # run PHP against the WP install
node tests/harness/render.mjs "/" "/?s=x"           # render routes, capture HTML + errors
```

Helper scripts used this session: `theme_probe.php`, `db_switch.php` (theme switch via SQLite, so an unbootable theme cannot lock the site), `activate_plugins.php`, `elementor_probe.php`, `core_probe.php`, `core_admin.php`, `virgol_theme_probe.php`.

## 4. What the environment can and cannot prove

| Capability | Status |
|---|---|
| Activate a theme/plugin, run PHP, inspect hooks, query DB | **available** |
| Render front-end routes and detect fatals/notices | **available** |
| Verify Elementor widget registration | **available** |
| Verify WooCommerce shop/product/cart/checkout flows | **unavailable** (WooCommerce not installable) |
| Verify WoodMart-based work | **unavailable** (supplied build cannot boot) |
| Visual/browser verification, screenshots, responsive widths | **unavailable** (no browser binaries, CDN blocked) |
| Composer/`vendor` installs | unavailable (packagist blocked) |

This table is the honesty boundary for every "verified" claim in the project documents: anything requiring WooCommerce, WoodMart or a browser is recorded as **not yet verified**, never as passing.
