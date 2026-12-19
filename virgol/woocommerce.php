<?php
/**
 * VIRGOL — WooCommerce page wrapper.
 *
 * Wraps every WooCommerce page (shop archives, product pages, cart,
 * checkout, account) in the unified storefront layout: chrome header and
 * footer come from the theme templates, the page title band from the
 * chrome engine, and the WooCommerce payload renders inside the
 * storefront container.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

get_header();

if ( class_exists( 'VIRGOL_Child\Render\Chrome' ) ) {
        VIRGOL_Child\Render\Chrome::page_title_band();
}
?>
<main id="vgl-content" class="vgl-main" role="main">
        <div class="vgl-container">
                <?php woocommerce_content(); ?>
        </div>
</main>
<?php
get_footer();
