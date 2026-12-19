<?php
/**
 * Creates the WooCommerce fixtures the store-integration suite asserts against.
 *
 * Real objects through the public CRUD API only: two product attributes, a category,
 * three simple products (on sale, sold out, plain) and one variable product with four
 * variations (one sold out), plus two reviews so average rating is real. Idempotent:
 * running it twice changes nothing.
 */
ini_set( 'display_errors', '1' );
error_reporting( E_ALL );
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

if ( ! class_exists( 'WooCommerce' ) || ! defined( 'WC_VERSION' ) ) {
	echo "WC_SEED=skipped (no WooCommerce)\n";
	exit( 0 );
}

$created = array();

function vgl_seed_say( string $message ): void {
	echo '  ' . $message . "\n";
}

/* ---------------------------------------------------------------- attributes */
$attribute_ids = array();

foreach ( array(
	array( 'name' => 'Color', 'slug' => 'color', 'type' => 'color' ),
	array( 'name' => 'Size', 'slug' => 'size', 'type' => 'select' ),
) as $args ) {
	$existing = 0;

	foreach ( wc_get_attribute_taxonomies() as $taxonomy ) {
		if ( $args['slug'] === $taxonomy->attribute_name ) {
			$existing = (int) $taxonomy->attribute_id;
		}
	}

	if ( ! $existing ) {
		$id = wc_create_attribute( $args );

		if ( is_wp_error( $id ) ) {
			vgl_seed_say( 'attribute ' . $args['slug'] . ' failed: ' . $id->get_error_message() );
			continue;
		}

		$existing = (int) $id;
	}

	$attribute_ids[ 'pa_' . $args['slug'] ] = $existing;
}

delete_transient( 'wc_attribute_taxonomies' );

/* --------------------------------------------------------------------- terms */
foreach ( array( 'pa_color' => array( 'Blue' => '1e3a8a', 'Red' => 'b91c1c' ), 'pa_size' => array( 'M' => 'm', 'L' => 'l' ) ) as $taxonomy => $terms ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		vgl_seed_say( 'taxonomy ' . $taxonomy . ' not registered yet (run again after this request)' );
		continue;
	}

	foreach ( $terms as $name => $slug ) {
		if ( ! term_exists( $slug, $taxonomy ) ) {
			wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
		}
	}
}

$category = term_exists( 'apparel', 'product_cat' );

if ( ! $category ) {
	$category = wp_insert_term( 'Apparel', 'product_cat', array( 'slug' => 'apparel' ) );
}

$cat_id = is_array( $category ) ? (int) $category['term_id'] : 0;

/* --------------------------------------------------------------------- media */
function vgl_seed_image( string $slug ): int {
	$source = '/theme/virgol/screenshot.png';

	if ( ! file_exists( $source ) ) {
		return 0;
	}

	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_key'    => '_virgol_seed_slug',
			'meta_value'  => $slug,
		)
	);

	if ( $existing ) {
		return (int) $existing[0];
	}

	$uploads = wp_upload_dir();
	$target  = $uploads['path'] . '/virgol-' . $slug . '.png';

	if ( ! file_exists( $target ) ) {
		copy( $source, $target );
	}

	$id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => 'VIRGOL seed ' . $slug,
			'post_status'    => 'inherit',
		),
		$target
	);

	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	update_post_meta( (int) $id, '_virgol_seed_slug', $slug );

	$meta = wp_generate_attachment_metadata( (int) $id, $target );

	if ( is_array( $meta ) && $meta ) {
		wp_update_attachment_metadata( (int) $id, $meta );
	} else {
		update_post_meta( (int) $id, '_wp_attached_file', str_replace( $uploads['basedir'] . '/', '', $target ) );
	}

	return (int) $id;
}

$image_tee    = vgl_seed_image( 'tee' );
$image_hoodie = vgl_seed_image( 'hoodie' );

/* ---------------------------------------------------------- simple products */
function vgl_seed_simple( string $slug, string $name, float $regular, float $sale, int $stock, int $image, int $cat_id ): ?WC_Product {
	$existing = get_posts(
		array(
			'post_type'   => 'product',
			'name'        => $slug,
			'numberposts' => 1,
			'fields'      => 'ids',
			'post_status' => 'any',
		)
	);

	if ( $existing ) {
		return wc_get_product( (int) $existing[0] ) ?: null;
	}

	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_slug( $slug );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_regular_price( (string) $regular );

	if ( $sale > 0 ) {
		$product->set_sale_price( (string) $sale );
	}

	$product->set_manage_stock( true );
	$product->set_stock_quantity( $stock );
	$product->set_stock_status( $stock > 0 ? 'instock' : 'outofstock' );
	$product->set_short_description( 'Seeded product for integration verification.' );

	if ( $cat_id ) {
		$product->set_category_ids( array( $cat_id ) );
	}

	if ( $image ) {
		$product->set_image_id( $image );
	}

	$id = $product->save();

	return $id ? wc_get_product( (int) $id ) : null;
}

$tee = vgl_seed_simple( 'virgol-classic-tee', 'VIRGOL Classic Tee', 49.99, 34.99, 12, $image_tee, $cat_id );
$cap = vgl_seed_simple( 'virgol-sold-out-cap', 'VIRGOL Sold Out Cap', 29.00, 0, 0, 0, $cat_id );
$mug = vgl_seed_simple( 'virgol-minimal-mug', 'VIRGOL Minimal Mug', 18.50, 0, 40, 0, $cat_id );

/* -------------------------------------------------------- variable product */
$existing = get_posts(
	array(
		'post_type'   => 'product',
		'name'        => 'virgol-hoodie',
		'numberposts' => 1,
		'fields'      => 'ids',
		'post_status' => 'any',
	)
);

if ( $existing ) {
	$hoodie_id = (int) $existing[0];

	// Re-link taxonomy terms: a product created before its attributes were registered
	// has no term relationships, and a real admin save repairs that.
	$hoodie = wc_get_product( $hoodie_id );

	if ( $hoodie && taxonomy_exists( 'pa_color' ) && taxonomy_exists( 'pa_size' ) ) {
		$attributes = array();

		foreach ( array( 'pa_color', 'pa_size' ) as $position => $taxonomy ) {
			if ( ! isset( $attribute_ids[ $taxonomy ] ) ) {
				continue;
			}

			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );

			if ( is_wp_error( $terms ) || ! $terms ) {
				continue;
			}

			$attribute = new WC_Product_Attribute();
			$attribute->set_id( $attribute_ids[ $taxonomy ] );
			$attribute->set_name( $taxonomy );
			$attribute->set_options( wp_list_pluck( $terms, 'term_id' ) );
			$attribute->set_position( $position );
			$attribute->set_visible( true );
			$attribute->set_variation( true );

			$attributes[] = $attribute;
		}

		if ( $attributes ) {
			$hoodie->set_attributes( $attributes );
			$hoodie->save();
			WC_Product_Variable::sync( $hoodie_id );
		}
	}
} else {
	$hoodie  = new WC_Product_Variable();
	$parent  = $hoodie;
	$parent->set_name( 'VIRGOL Hoodie' );
	$parent->set_slug( 'virgol-hoodie' );
	$parent->set_status( 'publish' );
	$parent->set_short_description( 'Variable product with colour and size swatches.' );

	if ( $cat_id ) {
		$parent->set_category_ids( array( $cat_id ) );
	}

	if ( $image_hoodie ) {
		$parent->set_image_id( $image_hoodie );
	}

	$attributes = array();

	foreach ( array( 'pa_color' => 0, 'pa_size' => 1 ) as $taxonomy => $position ) {
		if ( ! taxonomy_exists( $taxonomy ) || ! isset( $attribute_ids[ $taxonomy ] ) ) {
			continue;
		}

		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );

		if ( is_wp_error( $terms ) || ! $terms ) {
			continue;
		}

		$attribute = new WC_Product_Attribute();
		$attribute->set_id( $attribute_ids[ $taxonomy ] );
		$attribute->set_name( $taxonomy );
		$attribute->set_options( wp_list_pluck( $terms, 'term_id' ) );
		$attribute->set_position( $position );
		$attribute->set_visible( true );
		$attribute->set_variation( true );

		$attributes[] = $attribute;
	}

	$parent->set_attributes( $attributes );
	$hoodie_id = (int) $parent->save();

	$combinations = array(
		array( 'pa_color' => '1e3a8a', 'pa_size' => 'm', 'price' => 79.00, 'sale' => 59.00, 'stock' => 5 ),
		array( 'pa_color' => '1e3a8a', 'pa_size' => 'l', 'price' => 79.00, 'sale' => 0, 'stock' => 2 ),
		array( 'pa_color' => 'b91c1c', 'pa_size' => 'm', 'price' => 84.00, 'sale' => 0, 'stock' => 0 ),
		array( 'pa_color' => 'b91c1c', 'pa_size' => 'l', 'price' => 84.00, 'sale' => 64.00, 'stock' => 7 ),
	);

	foreach ( $combinations as $combination ) {
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $hoodie_id );
		$variation->set_attributes( array( 'pa_color' => $combination['pa_color'], 'pa_size' => $combination['pa_size'] ) );
		$variation->set_regular_price( (string) $combination['price'] );

		if ( $combination['sale'] > 0 ) {
			$variation->set_sale_price( (string) $combination['sale'] );
		}

		$variation->set_manage_stock( true );
		$variation->set_stock_quantity( (int) $combination['stock'] );
		$variation->set_stock_status( $combination['stock'] > 0 ? 'instock' : 'outofstock' );
		$variation->save();
	}

	WC_Product_Variable::sync( $hoodie_id );
}

/* ------------------------------------------------------------------ reviews */
if ( $tee instanceof WC_Product ) {
	$has_reviews = get_comments( array( 'post_id' => $tee->get_id(), 'type' => 'review', 'count' => true ) );

	if ( ! $has_reviews ) {
		foreach ( array( 5, 4 ) as $index => $stars ) {
			$comment_id = wp_insert_comment(
				array(
					'comment_post_ID'      => $tee->get_id(),
					'comment_author'       => 'Seed Reviewer ' . ( $index + 1 ),
					'comment_author_email' => 'reviewer' . $index . '@example.com',
					'comment_content'      => 'Seeded review for rating verification.',
					'comment_approved'     => 1,
					'comment_type'         => 'review',
				)
			);

			if ( $comment_id ) {
				add_comment_meta( $comment_id, 'rating', $stars, true );
				add_comment_meta( $comment_id, 'verified', 1, true );
			}
		}

		if ( method_exists( 'WC_Comments', 'maybe_update_product_average_rating' ) ) {
			WC_Comments::maybe_update_product_average_rating( $tee->get_id() );
		} elseif ( method_exists( 'WC_Comments', 'clear_transients' ) ) {
			WC_Comments::clear_transients( $tee->get_id() );
		}
	}
}

if ( $tee instanceof WC_Product && $cap instanceof WC_Product && $mug instanceof WC_Product ) {
	update_option(
		'virgol_seed',
		array(
			'tee'      => $tee->get_id(),
			'cap'      => $cap->get_id(),
			'mug'      => $mug->get_id(),
			'hoodie'   => $hoodie_id,
			'category' => $cat_id,
		),
		false
	);
}

echo 'WC_SEED=done products=' . (int) wp_count_posts( 'product' )->publish . "\n";
