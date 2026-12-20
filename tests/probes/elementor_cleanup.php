<?php
/** Removes the fixtures created by elementor_fixture.php and the class-probe page. */
require '/wp/wp-load.php';

$pages = array( 'vlg-el-products', 'vlg-el-cats', 'vlg-el-class' );

foreach ( $pages as $slug ) {
	$page = get_page_by_path( $slug );

	if ( $page instanceof WP_Post ) {
		wp_delete_post( $page->ID, true );
		echo "removed page {$slug}\n";
	}
}

$template = get_page_by_path( 'vgl-pro-product', OBJECT, 'elementor_library' );

if ( $template instanceof WP_Post ) {
	delete_post_meta( $template->ID, '_elementor_conditions' );
	wp_delete_post( $template->ID, true );
	echo "removed template vgl-pro-product\n";
}

if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
	\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->get_cache()->regenerate();
}

echo "ELEMENTOR_FIXTURES=removed\n";
