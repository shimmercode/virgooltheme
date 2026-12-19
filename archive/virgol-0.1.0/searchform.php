<?php
/**
 * Search form.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;

$virgol_id = 'vg-search-' . wp_unique_id();

// When WooCommerce is active the form searches products by default.
$virgol_post_type = ( function_exists( 'wc_get_page_permalink' ) && class_exists( 'WooCommerce' ) ) ? 'product' : 'post';
?>
<form role="search" method="get" class="vg-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $virgol_id ); ?>">
		<?php esc_html_e( 'Search', 'virgol' ); ?>
	</label>
	<input
		type="search"
		id="<?php echo esc_attr( $virgol_id ); ?>"
		class="vg-search-form__input"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		name="s"
		placeholder="<?php echo esc_attr( 'product' === $virgol_post_type ? __( 'Search products…', 'virgol' ) : __( 'Search…', 'virgol' ) ); ?>"
		required
	>
	<?php if ( 'product' === $virgol_post_type ) : ?>
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>
	<button type="submit" class="vg-search-form__submit vg-btn vg-btn--primary">
		<?php esc_html_e( 'Search', 'virgol' ); ?>
	</button>
</form>
