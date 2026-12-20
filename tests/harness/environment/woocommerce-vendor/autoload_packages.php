<?php
/**
 * Harness stand-in for WooCommerce's generated Composer autoloader.
 *
 * Release builds ship a `vendor/` tree produced by Composer + Jetpack Autoloader; the
 * GitHub source tag does not. The two namespace roots WooCommerce itself resolves from
 * `includes/` are mapped explicitly (everything else lives under `src/`), and the
 * hand-written shims for missing third-party packages are loaded here.
 */

spl_autoload_register(
	static function ( $class ) {
		$map = array(
			'Automattic\\WooCommerce\\RestApi\\' => dirname( __DIR__ ) . '/includes/rest-api/',
			'Automattic\\WooCommerce\\Internal\\Admin\\' => dirname( __DIR__ ) . '/src/Internal/Admin/',
			'Automattic\\WooCommerce\\' => dirname( __DIR__ ) . '/src/',
		);

		foreach ( $map as $prefix => $base ) {
			if ( 0 !== strpos( $class, $prefix ) ) {
				continue;
			}
			$relative = str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) );
			$file     = $base . $relative . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
			return;
		}
	}
);

require_once __DIR__ . '/wc-test-shims.php';
require_once __DIR__ . '/block-scanner-shim.php';

return true;
