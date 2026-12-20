<?php
/**
 * Placeholder for the generated feature-flag config. Release builds generate this file
 * from the monorepo build; the GitHub source tag does not ship it. The harness exercises
 * the storefront, not WooCommerce Admin's feature flags, so the safe answer is "no
 * features explicitly enabled".
 *
 * @package WooCommerce\Admin
 */

namespace Automattic\WooCommerce\Internal\Admin;

/**
 * Returns the enabled WooCommerce Admin features.
 *
 * @return array<string, bool>
 */
function wc_admin_get_feature_config() {
	return array();
}

return array();
