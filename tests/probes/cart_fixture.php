<?php
/**
 * Test fixture: a page using WooCommerce's classic cart shortcode.
 *
 * The store's own cart page uses the Cart *block*, which renders its items client-side;
 * the classic shortcode lets the harness verify server-rendered cart markup with a real
 * cart. The page is clearly marked and can be removed by `cart_fixture.php?remove=1`.
 */
require '/wp/wp-load.php';

$seed    = (array) get_option( 'virgol_seed', array() );
$tee_id  = (int) ( $seed['tee'] ?? 0 );

// The gate adds this product to the cart by id; ids differ between installs, so the
// fixture owns the lookup instead of the caller hard-coding one.
echo 'TEE_ID=' . $tee_id . "\n";

$existing = get_page_by_path( 'vlg-test-cart' );

if ( $existing instanceof WP_Post ) {
	echo 'CART_FIXTURE=' . $existing->post_name . "\n";
	exit( 0 );
}

$id = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'VIRGOL test cart',
		'post_name'    => 'vlg-test-cart',
		'post_content' => '[woocommerce_cart]',
	)
);

echo is_wp_error( $id ) ? 'CART_FIXTURE=error ' . $id->get_error_message() . "\n" : 'CART_FIXTURE=vlg-test-cart' . "\n";
