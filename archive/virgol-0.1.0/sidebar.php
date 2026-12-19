<?php
/**
 * Context-aware sidebar.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;

$virgol_sidebar = 'sidebar-blog';

if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_product_taxonomy() ) ) {
	$virgol_sidebar = 'sidebar-shop';
}

if ( ! is_active_sidebar( $virgol_sidebar ) ) {
	return;
}
?>
<aside class="vg-layout__sidebar" role="complementary">
	<?php dynamic_sidebar( $virgol_sidebar ); ?>
</aside>
