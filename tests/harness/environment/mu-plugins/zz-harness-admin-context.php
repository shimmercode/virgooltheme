<?php
/**
 * Harness-only: run setup scripts with an administrator as the current user.
 *
 * Elementor's page-settings manager throws "Access denied." when it saves settings
 * outside WP-CLI without a capable user, and WooCommerce's installer creates pages
 * during `init` — i.e. before any harness script can authenticate. A setup script
 * declares VIRGOL_HARNESS_ADMIN before loading WordPress; front-end renders never do,
 * so anonymous storefront requests stay anonymous.
 */

$virgol_admin_context = ( defined( 'VIRGOL_HARNESS_ADMIN' ) && VIRGOL_HARNESS_ADMIN )
	// Setup and probe scripts never set a request URI; the render harness always does.
	|| empty( $_SERVER['REQUEST_URI'] );

if ( $virgol_admin_context ) {
	add_action(
		'plugins_loaded',
		static function () {
			$admins = get_users(
				array(
					'role'   => 'administrator',
					'number' => 1,
					'fields' => 'ID',
				)
			);

			if ( $admins ) {
				wp_set_current_user( (int) $admins[0] );
			}
		},
		0
	);
}
