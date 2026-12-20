<?php
/**
 * Test fixture: wishlist and compare pages using the module shortcodes.
 *
 * The store ships these pages with the demo; the harness needs them as ordinary pages so
 * the guest path (browser-stored lists) can be rendered by a real request.
 */
require '/wp/wp-load.php';

$pages = array(
	'vlg-test-wishlist' => array( 'VIRGOL test wishlist', '[virgol_favorites]' ),
	'vlg-test-compare'  => array( 'VIRGOL test compare', '[virgol_compare]' ),
);

$out = array();

foreach ( $pages as $slug => $definition ) {
	$existing = get_page_by_path( $slug );

	if ( $existing instanceof WP_Post ) {
		$out[] = $slug . '=' . $existing->ID;
		continue;
	}

	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $definition[0],
			'post_name'    => $slug,
			'post_content' => $definition[1],
		)
	);

	$out[] = $slug . '=' . ( is_wp_error( $id ) ? 'error' : $id );
}

echo 'LISTS_FIXTURE=' . implode( ',', $out ) . "\n";
