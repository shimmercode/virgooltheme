<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$want = array(
	'virgol-core/virgol-core.php',
	'woocommerce/woocommerce.php',
	'elementor/elementor.php',
	'elementor-pro/elementor-pro.php',
);

echo "available:\n";
foreach ( (array) get_plugins() as $file => $data ) {
	echo "  $file {$data['Version']}\n";
}

foreach ( $want as $file ) {
	$all = get_plugins();
	if ( ! isset( $all[ $file ] ) ) {
		echo "MISSING $file\n";
		continue;
	}
	$result = activate_plugin( $file );
	echo 'activate ' . $file . ': ' . ( is_wp_error( $result ) ? 'ERROR ' . $result->get_error_message() : 'ok' ) . "\n";
}
echo 'active: ' . implode( ', ', (array) get_option( 'active_plugins' ) ) . "\n";
