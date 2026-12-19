<?php
/**
 * VIRGOL Core - Permission manager.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Permissions;

use VIRGOL\Core\Contracts\PermissionManagerInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Central capability: `virgol_manage_core`.
 */
final class PermissionManager implements PermissionManagerInterface {

	/**
	 * The VIRGOL management capability.
	 */
	public const CAPABILITY = 'virgol_manage_core';

	/**
	 * Grants the capability to administrators (activation hook).
	 */
	public static function register_capability(): void {
		$role = get_role( 'administrator' );

		if ( $role && ! $role->has_cap( self::CAPABILITY ) ) {
			$role->add_cap( self::CAPABILITY );
		}
	}

	/**
	 * Removes the capability (uninstall only).
	 */
	public static function unregister_capability(): void {
		$role = get_role( 'administrator' );

		if ( $role && $role->has_cap( self::CAPABILITY ) ) {
			$role->remove_cap( self::CAPABILITY );
		}
	}

	/**
	 * Static convenience wrapper used by screen/save guards.
	 *
	 * Same verdict as `can()`, so a guard never denies an administrator merely
	 * because the custom capability was never persisted to the role (upgraded
	 * sites, imported databases, role-management plugins).
	 */
	public static function can_manage(): bool {
		return ( new self() )->can();
	}

	/**
	 * {@inheritDoc}
	 */
	public function can( int $user_id = 0 ): bool {
		$user = $user_id > 0 ? get_userdata( $user_id ) : wp_get_current_user();

		if ( ! $user || ! $user->exists() ) {
			return false;
		}

		$allowed = $user->has_cap( self::CAPABILITY ) || $user->has_cap( 'manage_options' );

		/**
		 * Filters VIRGOL management permission (e.g. shop-manager grant).
		 *
		 * @param bool $allowed Current verdict.
		 * @param int  $user_id User id.
		 */
		return (bool) apply_filters( 'virgol/core/user_can_manage', $allowed, $user->ID );
	}

	/**
	 * {@inheritDoc}
	 */
	public function rest_permission() {
		if ( $this->can() ) {
			return true;
		}

		return new \WP_Error(
			'virgol_forbidden',
			__( 'You are not allowed to manage VIRGOL.', 'virgol-core' ),
			array( 'status' => 403 )
		);
	}
}
