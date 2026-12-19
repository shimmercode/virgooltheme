<?php
/**
 * VIRGOL Core - Permission manager contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Central capability contract: `virgol_manage_core` guards the whole
 * VIRGOL admin surface and the `virgol/v1` REST namespace.
 */
interface PermissionManagerInterface {

	/**
	 * Whether the user may manage VIRGOL.
	 *
	 * @param int $user_id 0 = current user.
	 */
	public function can( int $user_id = 0 ): bool;

	/**
	 * Permission callback for `register_rest_route()`.
	 *
	 * @return true|\WP_Error
	 */
	public function rest_permission();
}
