<?php
/**
 * Static page.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="vg-container vg-page">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'vg-entry' ); ?>>
			<?php if ( ! is_front_page() ) : ?>
				<header class="vg-entry__head">
					<h1 class="vg-entry__title"><?php the_title(); ?></h1>
				</header>
			<?php endif; ?>

			<div class="vg-entry__content entry-content">
				<?php
				the_content();

				wp_link_pages(
					array(
						'before' => '<nav class="vg-entry__pages">',
						'after'  => '</nav>',
					)
				);
				?>
			</div>
		</article>

		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
	?>
</div>
<?php
get_footer();
