<?php
/**
 * Test fixtures for the Elementor commerce integration:
 *
 *  1. `vlg-el-products`  — page built with the VIRGOL Products Grid widget on real products.
 *  2. `vlg-el-cats`      — page built with the VIRGOL Category Tiles widget on real terms.
 *  3. `VGL Pro product`  — Elementor Pro single-product template (condition: all products).
 *
 * Everything is written through official Elementor APIs (documents + conditions), never by
 * hand-crafting meta.
 */
require '/wp/wp-load.php';

if ( ! did_action( 'elementor/loaded' ) ) {
	echo "ELEMENTOR=absent\n";
	exit( 0 );
}

/**
 * Saves an Elementor document with the given elements.
 *
 * @param int                  $post_id  Post id.
 * @param array<int, mixed>    $elements Elementor elements tree.
 */
function vgl_save_elements( int $post_id, array $elements ): void {
	$document = \Elementor\Plugin::$instance->documents->get( $post_id );

	if ( ! $document ) {
		echo "ELEMENTOR=document-missing\n";
		exit( 1 );
	}

	$document->save(
		array(
			'elements' => $elements,
			'settings' => array( 'template' => 'elementor_canvas' ),
		)
	);
}

/**
 * Section → column → widget.
 *
 * @param string              $widget   Widget name.
 * @param array<string,mixed> $settings Widget settings.
 * @return array<int, mixed>
 */
function vgl_widget_section( string $widget, array $settings ): array {
	return array(
		array(
			'id'       => substr( md5( $widget . wp_json_encode( $settings ) ), 0, 8 ),
			'elType'   => 'section',
			'settings' => array(),
			'elements' => array(
				array(
					'id'       => substr( md5( 'col' . $widget ), 0, 8 ),
					'elType'   => 'column',
					'settings' => array( '_column_size' => 100 ),
					'elements' => array(
						array(
							'id'         => substr( md5( 'wid' . $widget ), 0, 8 ),
							'elType'     => 'widget',
							'widgetType' => $widget,
							'settings'   => $settings,
							'elements'   => array(),
						),
					),
				),
			),
		),
	);
}

/**
 * Creates (or reuses) a page and saves Elementor data into it.
 *
 * @param string              $slug     Page slug.
 * @param string              $title    Page title.
 * @param string              $widget   Widget name.
 * @param array<string,mixed> $settings Widget settings.
 */
function vgl_build_page( string $slug, string $title, string $widget, array $settings ): void {
	$page = get_page_by_path( $slug );
	$id   = $page instanceof WP_Post ? (int) $page->ID : (int) wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => $title,
			'post_name'   => $slug,
		)
	);

	update_post_meta( $id, '_wp_page_template', 'elementor_canvas' );
	vgl_save_elements( $id, vgl_widget_section( $widget, $settings ) );

	echo 'PAGE=' . $slug . ' ID=' . $id . "\n";
}

vgl_build_page(
	'vlg-el-products',
	'VIRGOL products grid',
	'virgol_products_grid',
	array(
		'count'         => 4,
		'orderby'       => 'price',
		'in_stock_only' => 'yes',
		'columns'       => '4',
		'preset'        => 'default',
	)
);

vgl_build_page(
	'vlg-el-cats',
	'VIRGOL category tiles',
	'virgol_category_tiles',
	array(
		'count'      => 4,
		'show_count' => 'yes',
	)
);

/* ---------------------- Elementor Pro single-product template --------------------- */
$template = get_page_by_path( 'vgl-pro-product', OBJECT, 'elementor_library' );

$template_id = $template instanceof WP_Post ? (int) $template->ID : (int) wp_insert_post(
	array(
		'post_type'   => 'elementor_library',
		'post_status' => 'publish',
		'post_title'  => 'VGL Pro product',
		'post_name'   => 'vgl-pro-product',
	)
);

update_post_meta( $template_id, '_elementor_template_type', 'product' );
update_post_meta( $template_id, '_elementor_edit_mode', 'builder' );

$heading = array(
	array(
		'id'       => 'vglpro01',
		'elType'   => 'section',
		'settings' => array(),
		'elements' => array(
			array(
				'id'       => 'vglpro02',
				'elType'   => 'column',
				'settings' => array( '_column_size' => 100 ),
				'elements' => array(
					array(
						'id'         => 'vglpro03',
						'elType'     => 'widget',
						'widgetType' => 'heading',
						'settings'   => array(
							'title'       => 'VGL PRO PRODUCT TEMPLATE',
							'header_size' => 'h1',
						),
						'elements'   => array(),
					),
					array(
						'id'         => 'vglpro04',
						'elType'     => 'widget',
						'widgetType' => 'woocommerce-product-title',
						'settings'   => array(),
						'elements'   => array(),
					),
				),
			),
		),
	),
);

vgl_save_elements( $template_id, $heading );

\ElementorPro\Modules\ThemeBuilder\Module::instance()
	->get_conditions_manager()
	->save_conditions( $template_id, array( 'include/product' ) );

$saved = get_post_meta( $template_id, '_elementor_conditions', true );

echo 'TEMPLATE=product ID=' . $template_id . ' conditions=' . wp_json_encode( $saved ) . "\n";
