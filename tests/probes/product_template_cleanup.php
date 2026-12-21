<?php
/**
 * Removes the product-template fixtures so a later gate step sees the native layout again.
 *
 * Templates are drafted rather than deleted first: the conditions cache is regenerated from
 * post meta, so a template that still carries conditions would otherwise keep winning.
 */
require '/wp/wp-load.php';

$slugs = array( 'vgl-product-apparel', 'vgl-product-cap' );

foreach ( $slugs as $slug ) {
	$template = get_page_by_path( $slug, OBJECT, 'elementor_library' );

	if ( ! $template instanceof WP_Post ) {
		continue;
	}

	delete_post_meta( (int) $template->ID, '_elementor_conditions' );
	wp_update_post(
		array(
			'ID'          => (int) $template->ID,
			'post_status' => 'draft',
		)
	);

	echo "drafted template {$slug}\n";
}

if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
	\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->get_cache()->regenerate();
	echo 'conditions=' . wp_json_encode( get_option( 'elementor_pro_theme_builder_conditions' ) ) . "\n";
}

echo "PRODUCT_TEMPLATE_FIXTURES=removed\n";
