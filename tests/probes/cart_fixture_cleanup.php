<?php
/** Removes the classic-cart fixture page created by cart_fixture.php. */
require '/wp/wp-load.php';

$page = get_page_by_path( 'vlg-test-cart' );

if ( $page instanceof WP_Post ) {
	wp_delete_post( $page->ID, true );
}

echo "CART_FIXTURE=removed\n";
