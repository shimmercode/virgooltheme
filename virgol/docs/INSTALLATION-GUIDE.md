# VIRGOL 2.0.0 — Installation Guide

One theme. One installation. One unified administration experience. One integrated ecosystem.

`virgol-theme-2.0.0.zip` is a self-contained WordPress + WooCommerce theme. There is **no parent theme, no mandatory plugin and no second ZIP**: `virgol-core`, `virgol-child`, `virgol-visual-builder`, `virgol-elementor`, `virgol-modules` and `virgol-motion-slider` are internal source modules that ship inside this single theme.

---

## 1. Requirements

| Component | Minimum | Verified with |
| --- | --- | --- |
| WordPress | 6.5 | 6.9 (fa_IR) |
| PHP | 7.4 | 8.2.32 |
| WooCommerce | 8.0 | 10.4.1 (HPOS enabled) |
| Database | MySQL 8.0+ / MariaDB 10.6+ | MariaDB 11.4.5 |
| Elementor | optional (free) | 4.4.3 — theme is fully functional without it |

## 2. Install (WordPress admin)

1. **Plugins → Add New → Upload** — install and activate **WooCommerce** first. Complete its setup wizard (store country, currency) at your pace; VIRGOL works regardless.
2. **Appearance → Themes → Add New → Upload Theme** — choose `virgol-theme-2.0.0.zip`, install, then **Activate**.
3. On activation VIRGOL automatically:
   - runs its versioned database migrations (ledger recorded in `wp_virgol_migrations`),
   - creates the storefront pages it needs (home, shop support pages, tracking, about),
   - seeds safe storefront defaults (does **not** overwrite existing values),
   - records the installation marker and an audit entry.
4. Go to **ویروگل (VIRGOL) → پیشخوان** — the unified Persian RTL dashboard. Open **ماژول‌ها** and activate the capability modules you want (wallet, loyalty, OTP, invoicing, …). Modules are independent; each activation creates its own tables through the module registry.
5. Optionally set a static homepage: the theme creates a home page and points WordPress at it automatically when unset.

**WP-CLI equivalent**

```bash
wp plugin install woocommerce --activate
wp theme install virgol-theme-2.0.0.zip --activate
wp eval 'foreach (["otp-auth","geo-iran","address-book","invoicing","postal-label","order-tracking","wallet","loyalty","search-engine","customer-dashboard","warranty","favorites","account-security","campaign","abandoned-cart","price-alert","bundle"] as $m) { virgol()->modules()->activate($m); }'
```

## 3. Verify the installation (2 minutes)

1. Homepage `/` renders the VIRGOL chrome (announcement bar, header, Motion hero, product sections) — Persian, RTL.
2. `/shop/` shows the archive with filters, live search, and the product card engine.
3. `VIRGOL → Visual Builder` opens the canvas editor; save a template with the condition «صفحه اصلی» and confirm it renders on the homepage.
4. `VIRGOL → ماژول‌ها` shows your active modules; the diagnostics tile on the dashboard should show PHP/WP/Woo versions and HPOS = فعال.
5. Add a product to the cart and reach `/checkout/` — order appears in WooCommerce → Orders and (with HPOS) in `wp_wc_orders`.

## 4. Elementor integration

VIRGOL works **without Elementor**. When Elementor is active, four native widgets register automatically: Builder Template, Category Tiles, Motion Slider, Products Grid. No companion plugin, no activation step.

## 5. Iranian capabilities (activation checklist)

| Capability | Where | Notes |
| --- | --- | --- |
| SMS OTP login | ماژول‌ها → otp-auth | Mock gateway for QA; set a real provider adapter in `VIRGOL → تنظیمات`. **Never** commit real credentials — they belong in the settings store. |
| Wallet (append-only ledger) | ماژول‌ها → wallet | Every balance change writes an immutable ledger row; solvency law enforced; admin adjustments audited. |
| Loyalty & tiers | ماژول‌ها → loyalty | Points accrue on completed orders; redemption rate filterable. |
| Invoicing / postal label | ماژول‌ها → invoicing, postal-label | Print actions appear on order admin screens. |
| Order tracking | ماژول‌ها → tracking | Public tracking page + REST. |
| Favorites / price alerts / warranty / bundles | ماژول‌ها → respective modules | Independent toggles; deactivation never deletes collected data. |

## 6. Demo content

See `docs/DEMO-IMPORTER.md`. Demo data is tagged (`_virgol_demo`) and the purge removes **only** tagged items — customer, order and non-demo content survive (verified).

## 7. Upgrades & data safety

- The theme keeps its own version (`style.css` header) and a DB version option (`virgol_db_version`); migrations are forward-only, versioned, idempotent, and recorded in `wp_virgol_migrations` with checksum + duration + status.
- Deactivating a capability module hides its UI but never drops its tables; uninstall routines never delete customer, order or wallet data.
- Historical 1.x releases stay untouched: the unified theme supersedes the six-package product but does not require or interact with those legacy packages.

## 8. Verify the download

`SHA256SUMS` in the release root contains the full SHA-256 of `virgol-theme-2.0.0.zip` (and the other release artifacts). Example:

```bash
sha256sum --check SHA256SUMS
```

## 9. Troubleshooting

| Symptom | Check |
| --- | --- |
| White screen after activation | PHP version ≥ 7.4; check `debug.log` — the theme degrades gracefully and logs to the VIRGOL logger (`VIRGOL → گزارش‌ها`) |
| Mega menu missing | The auto mega menu needs child product categories under a top-level category (shop contract) |
| Demo slider empty on an old install created before 2.0.0-final | Re-run the demo importer (idempotent) — pre-final builds wrote scenes to a legacy meta key |
| OTP code never arrives | Default gateway is `mock` by design; configure a real adapter and its credentials in settings |
| Permalinks 404 on products | Settings → Permalinks → Save (flushes rules); store must not use the "Plain" structure |
