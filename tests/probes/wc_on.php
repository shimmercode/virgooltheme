<?php
// Simulates a real wp-admin plugin activation request: WP_ADMIN is defined, so
// is_admin() is true exactly as in wp-admin/plugins.php.
define( 'WP_ADMIN', true );
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$r = activate_plugin( 'woocommerce/woocommerce.php' );
echo 'activated: ' . ( is_wp_error( $r ) ? 'ERROR ' . $r->get_error_message() : ( is_plugin_active( 'woocommerce/woocommerce.php' ) ? 'yes' : 'NO' ) ) . "\n";
