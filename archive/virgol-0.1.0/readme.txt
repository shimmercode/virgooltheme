=== VIRGOL ===
Contributors: virgol
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An independent WooCommerce theme with a header/footer builder, a token-based
design system, Elementor integration and first-class Persian/RTL support.

== Description ==

VIRGOL is a standalone commercial-grade WordPress theme. It does not require a
parent theme and does not bundle or depend on any third-party premium theme.

Features implemented in this build:

* Design system: every colour, type step, spacing step, radius and shadow is a CSS custom property generated from theme settings.
* Header and footer builders driven by declarative layouts (three header layouts, three footer layouts, four footer widget areas).
* Elementor integration: a VIRGOL widget category plus widgets that render real WooCommerce data through the theme's canonical product-card renderer.
* WooCommerce layer: shop toolbar, grid/list view, mini-cart fragments, quick view, wishlist, variation swatches, product badges.
* Persian and RTL support: self-hosted Vazirmatn font (SIL OFL), logical CSS properties throughout, RTL stylesheet.
* Admin control centre at Appearance → VIRGOL, with a live system status screen.
* Graceful degradation: without WooCommerce the shop modules stay dormant; without Elementor the theme renders its own templates. No fatal errors in either case.

== Requirements ==

* WordPress 6.4 or newer (tested up to 7.2)
* PHP 7.4 or newer
* WooCommerce (optional, required for commerce features)
* Elementor (optional, required for the widget library)

== Installation ==

1. Appearance → Themes → Add New → Upload Theme, choose `virgol-theme.zip`, install and activate.
2. Install WooCommerce if you need a shop.
3. Open Appearance → VIRGOL and set your brand colours, typography and layouts.
4. Assign menus under Appearance → Menus (locations: Primary, Top bar, Mobile, Footer).
5. Add widgets to the footer and sidebar areas under Appearance → Widgets.

== Frequently Asked Questions ==

= Does VIRGOL require Elementor Pro? =
No. Elementor Pro is supported but never required; the theme does not use Pro-only APIs.

= Does VIRGOL work without WooCommerce? =
Yes. The theme boots, renders and can be used as a content site; commerce modules only register when WooCommerce is active.

= Is the theme translation ready? =
Yes. All strings use the `virgol` text domain; `languages/virgol.pot` is the template.

== Changelog ==

= 0.1.0 =
* Initial engineering build: core bootstrap, service container, module registry.
* Settings schema with validation and the admin control centre.
* Design tokens and generated stylesheet.
* Header/footer builder and templates.
* WooCommerce integration layer, product card renderer, AJAX quick view, wishlist and cart fragments.
* Elementor category and first widgets.
* Persian font system and RTL stylesheet.
