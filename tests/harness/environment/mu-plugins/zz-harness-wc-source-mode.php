<?php
/**
 * Harness-only: WooCommerce runs from its GitHub source tag.
 *
 * Release builds bundle the `woocommerce/blueprint` package inside `vendor/`; the source
 * tag does not, yet the Blueprint feature class-loads its exporter classes as soon as the
 * feature is enabled. Disabling the feature through WooCommerce's own option keeps the
 * bootstrap honest — nothing is stubbed to look like it works.
 */

add_action(
	'muplugins_loaded',
	static function () {
		if ( ! is_dir( WP_PLUGIN_DIR . '/woocommerce' ) ) {
			return; // WooCommerce absent: nothing to do.
		}

		if ( 'no' !== get_option( 'woocommerce_feature_blueprint_enabled' ) ) {
			update_option( 'woocommerce_feature_blueprint_enabled', 'no' );
		}
	},
	1
);
