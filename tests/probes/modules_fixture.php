<?php
/**
 * Test fixture: the modules the commerce surfaces depend on.
 *
 * Wishlist and compare are owned by the Favorites module (durable storage + lists), so
 * the harness activates it the way a shop owner would. Without it the theme now renders
 * no heart/compare controls at all, which is the point: a control that cannot persist
 * anything is not shipped.
 */
require '/wp/wp-load.php';

$out = array();

foreach ( array( 'favorites' ) as $id ) {
	if ( ! function_exists( 'virgol' ) || null === virgol()->modules() ) {
		$out[] = $id . '=no-registry';
		continue;
	}

	$result = virgol()->modules()->activate( $id );

	$out[] = $id . '=' . ( is_wp_error( $result ) ? 'error:' . $result->get_error_code() : 'active' );
}

echo 'MODULES_FIXTURE=' . implode( ',', $out ) . "\n";
