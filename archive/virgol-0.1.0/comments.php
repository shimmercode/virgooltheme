<?php
/**
 * Comments template.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="vg-comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="vg-comments__title">
			<?php
			$virgol_count = get_comments_number();

			printf(
				/* translators: %s: comment count. */
				esc_html( _n( '%s comment', '%s comments', $virgol_count, 'virgol' ) ),
				esc_html( number_format_i18n( $virgol_count ) )
			);
			?>
		</h2>

		<ol class="vg-comments__list">
			<?php
			wp_list_comments(
				array(
					'style'      => 'ol',
					'short_ping' => true,
					'avatar_size' => 48,
				)
			);
			?>
		</ol>

		<?php
		the_comments_navigation(
			array(
				'prev_text' => esc_html__( 'Older comments', 'virgol' ),
				'next_text' => esc_html__( 'Newer comments', 'virgol' ),
			)
		);
		?>
	<?php endif; ?>

	<?php comment_form(); ?>
</section>
