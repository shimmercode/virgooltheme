<?php
/**
 * Test fixtures for the Elementor product template integration.
 *
 * Builds two Elementor Pro single-product templates through the official APIs:
 *
 *  1. `vgl-product-apparel` - condition: "In Category: Apparel". Full product page built
 *     from Elementor Pro's own WooCommerce widgets plus the VIRGOL benefits widget, and a
 *     heading whose text is a VIRGOL dynamic tag (the product price).
 *  2. `vgl-product-cap`     - condition: "Product: VIRGOL Sold Out Cap". Proves a
 *     product-specific template overrides the broader category one.
 *
 * Products outside both conditions (the digital Field Guide) must keep the native VIRGOL
 * layout — that fallback is what the probe checks.
 *
 * Nothing is hand-crafted: elements go through `$document->save()` and conditions through
 * the conditions manager, exactly like the editor does.
 */
require '/wp/wp-load.php';

if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) || ! class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
	echo "ELEMENTOR_PRO=absent\n";
	exit( 0 );
}

/**
 * Builds a section → column → widgets tree.
 *
 * @param array<int, array{widget:string, settings?:array<string,mixed>}> $widgets Widgets in order.
 * @return array<int, mixed>
 */
function vgl_pt_section( array $widgets ): array {
	$column_elements = array();

	foreach ( $widgets as $index => $widget ) {
		$column_elements[] = array(
			'id'         => substr( md5( 'vglpt' . $widget['widget'] . $index ), 0, 8 ),
			'elType'     => 'widget',
			'widgetType' => (string) $widget['widget'],
			'settings'   => isset( $widget['settings'] ) ? (array) $widget['settings'] : array(),
			'elements'   => array(),
		);
	}

	return array(
		array(
			'id'       => substr( md5( 'vglptsec' . wp_json_encode( $widgets ) ), 0, 8 ),
			'elType'   => 'section',
			'settings' => array(),
			'elements' => array(
				array(
					'id'       => substr( md5( 'vglptcol' . wp_json_encode( $widgets ) ), 0, 8 ),
					'elType'   => 'column',
					'settings' => array( '_column_size' => 100 ),
					'elements' => $column_elements,
				),
			),
		),
	);
}

/**
 * Creates or updates a product template.
 *
 * @param string              $slug       Post slug.
 * @param string              $title      Post title.
 * @param array<int, mixed>   $elements   Elementor tree.
 * @param array<int, mixed>   $conditions Conditions in `save_conditions()` shape.
 * @return int
 */
function vgl_pt_template( string $slug, string $title, array $elements, array $conditions ): int {
	$existing = get_page_by_path( $slug, OBJECT, 'elementor_library' );

	$id = $existing instanceof WP_Post ? (int) $existing->ID : (int) wp_insert_post(
		array(
			'post_type'   => 'elementor_library',
			'post_status' => 'publish',
			'post_title'  => $title,
			'post_name'   => $slug,
		)
	);

	update_post_meta( $id, '_elementor_template_type', 'product' );
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '' );

	// A template left behind by an earlier run may still be a draft (cleanup drafts it);
	// Elementor Pro only applies published templates.
	if ( 'publish' !== get_post_status( $id ) ) {
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'publish',
			)
		);
	}

	$document = \Elementor\Plugin::$instance->documents->get( $id );

	if ( ! $document ) {
		echo "TEMPLATE=missing-document ($slug)\n";
		exit( 1 );
	}

	$document->save( array( 'elements' => $elements ) );

	\ElementorPro\Modules\ThemeBuilder\Module::instance()
		->get_conditions_manager()
		->save_conditions( $id, $conditions );

	// `save()` can leave the edit-mode flag unset on a library post, and a template that is
	// not "built with Elementor" is silently ignored on the front end.
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );

	echo 'TEMPLATE=' . $slug . ' ID=' . $id . ' conditions=' . wp_json_encode( get_post_meta( $id, '_elementor_conditions', true ) )
		. ' built=' . ( $document->is_built_with_elementor() ? '1' : '0' ) . "\n";

	return $id;
}

$apparel = get_term_by( 'slug', 'apparel', 'product_cat' );
$cap     = get_page_by_path( 'virgol-sold-out-cap', OBJECT, 'product' );

if ( ! $apparel instanceof WP_Term || ! $cap instanceof WP_Post ) {
	echo "FIXTURES=missing\n";
	exit( 0 );
}

$price_tag         = '[elementor-tag id="vglprc1" name="virgol-product-data" settings="%7B%22field%22%3A%22price%22%7D"]';
$price_placeholder = 'قیمت محصول';

/* ------------------------------------------- 1. Category-wide product template */
$apparel_id = vgl_pt_template(
	'vgl-product-apparel',
	'VGL product template (apparel)',
	array_merge(
		vgl_pt_section(
			array(
				array(
					'widget'   => 'heading',
					'settings' => array(
						'title'       => 'VGL APPAREL TEMPLATE',
						'header_size' => 'h2',
					),
				),
				array(
					'widget'   => 'heading',
					'settings' => array(
						'title'       => $price_placeholder,
						'header_size' => 'h3',
						'__dynamic__' => array( 'title' => $price_tag ),
					),
				),
			)
		),
		vgl_pt_section(
			array(
				array( 'widget' => 'woocommerce-product-images' ),
				array( 'widget' => 'woocommerce-product-title' ),
				array( 'widget' => 'woocommerce-product-price' ),
				array( 'widget' => 'woocommerce-product-add-to-cart' ),
				array( 'widget' => 'virgol_product_benefits' ),
			)
		),
		vgl_pt_section(
			array(
				array( 'widget' => 'woocommerce-product-data-tabs' ),
				array( 'widget' => 'woocommerce-product-related' ),
			)
		)
	),
	array( array( 'include', 'product', 'in_product_cat', (string) $apparel->term_id ) )
);

/* ----------------------------------------- 2. Product-specific product template */
$cap_id = vgl_pt_template(
	'vgl-product-cap',
	'VGL product template (cap)',
	vgl_pt_section(
		array(
			array(
				'widget'   => 'heading',
				'settings' => array(
					'title'       => 'VGL CAP TEMPLATE',
					'header_size' => 'h2',
				),
			),
			array( 'widget' => 'woocommerce-product-price' ),
			array( 'widget' => 'woocommerce-product-add-to-cart' ),
		)
	),
	array( array( 'include', 'product', 'product', (string) $cap->ID ) )
);

/* The older fixture template applied to every product; it would win over both. */
$legacy = get_page_by_path( 'vgl-pro-product', OBJECT, 'elementor_library' );

if ( $legacy instanceof WP_Post ) {
	wp_update_post(
		array(
			'ID'          => (int) $legacy->ID,
			'post_status' => 'draft',
		)
	);
	echo 'LEGACY=drafted ID=' . (int) $legacy->ID . "\n";
}

echo 'APPAREL=' . $apparel_id . ' CAP_TEMPLATE=' . $cap_id . ' CAP_PRODUCT=' . (int) $cap->ID . "\n";
