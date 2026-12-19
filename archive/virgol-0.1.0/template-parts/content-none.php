<?php
/**
 * Empty state.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="vg-empty">
	<h2 class="vg-empty__title"><?php esc_html_e( 'Nothing found', 'virgol' ); ?></h2>
	<p class="vg-empty__text">
		<?php
		if ( is_search() ) {
			esc_html_e( 'No results matched your search. Try different keywords.', 'virgol' );
		} else {
			esc_html_e( 'There is no content here yet.', 'virgol' );
		}
		?>
	</p>
	<?php get_search_form(); ?>
</div>
