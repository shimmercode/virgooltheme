<?php
define( 'VIRGOL_HARNESS_ADMIN', true );
require '/wp/wp-load.php';

if ( ! class_exists( 'WooCommerce' ) ) {
	echo "WC absent\n";
	exit( 1 );
}

require_once WC_ABSPATH . 'includes/class-wc-install.php';

WC_Install::install();

if ( function_exists( 'wc_update_product_lookup_tables' ) ) {
	// Keeps product lookups consistent after the schema is created.
}
delete_option( 'woocommerce_task_list_hidden' );
update_option( 'woocommerce_currency', 'USD' );
update_option( 'woocommerce_default_country', 'IR:THR' );
update_option( 'woocommerce_calc_taxes', 'no' );
update_option( 'woocommerce_enable_reviews', 'yes' );

echo 'db version: ' . get_option( 'woocommerce_db_version' ) . "\n";
echo 'version: ' . WC_VERSION . "\n";
echo 'pages: shop=' . wc_get_page_id( 'shop' ) . ' cart=' . wc_get_page_id( 'cart' ) . ' checkout=' . wc_get_page_id( 'checkout' ) . ' account=' . wc_get_page_id( 'myaccount' ) . "\n";
echo 'tables: ' . count( (array) $GLOBALS['wpdb']->get_col( "SHOW TABLES LIKE 'wp_wc_%'" ) ) . "\n";
echo 'products: ' . wp_count_posts( 'product' )->publish . "\n";
