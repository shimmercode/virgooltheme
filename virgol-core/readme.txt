=== VIRGOL Core ===
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The unified VIRGOL layer: settings store, service container, event bus, module
registry, design tokens, REST surface and the Iranian commerce modules.

== Provenance ==
`app/` and `modules/` are carried verbatim from VIRGOL 2.0.0 (the project's own
GPLv2+ code). No business logic was rewritten during the extraction.

== Ownership ==
If the active theme already ships VIRGOL Core (`<theme>/app/Kernel.php`), this
plugin defines nothing and stays inert, so the classes are never declared twice.
Otherwise the plugin owns Core, which is what allows the commerce modules to
survive a theme change.

== Modules (17) ==
wallet, otp-auth, geo-iran, address-book, invoicing, postal-label,
order-tracking, loyalty, search-engine, customer-dashboard, warranty,
favorites, account-security, campaign, abandoned-cart, price-alert, bundle.

== Status ==
Module registration is verified in WordPress. Module behaviour (checkout,
orders, refunds, coupons) is not yet verified: WooCommerce is required and is
not part of the supplied sources.
