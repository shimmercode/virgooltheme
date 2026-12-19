<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$r = deactivate_plugins( 'woocommerce/woocommerce.php' );
echo 'deactivated: ' . ( is_wp_error( $r ) ? 'ERROR ' . $r->get_error_message() : ( is_plugin_active( 'woocommerce/woocommerce.php' ) ? 'STILL ACTIVE' : 'yes' ) ) . "\n";
