<?php
/**
 * Search results.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="vg-container vg-layout">
	<div class="vg-layout__primary">
		<header class="vg-page-head">
			<h1 class="vg-page-head__title">
				<?php
				printf(
					/* translators: %s: search query. */
					esc_html__( 'Results for “%s”', 'virgol' ),
					esc_html( get_search_query() )
				);
				?>
			</h1>
			<p class="vg-page-head__desc">
				<?php
				printf(
					/* translators: %d: number of results. */
					esc_html( _n( '%d result', '%d results', (int) $GLOBALS['wp_query']->found_posts, 'virgol' ) ),
					(int) $GLOBALS['wp_query']->found_posts
				);
				?>
			</p>
		</header>

		<?php if ( have_posts() ) : ?>
			<div class="vg-post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', get_post_type() );
				endwhile;
				?>
			</div>
			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => esc_html__( 'Previous', 'virgol' ),
					'next_text' => esc_html__( 'Next', 'virgol' ),
					'class'     => 'vg-pagination',
				)
			);
			?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>
	</div>

	<?php get_sidebar(); ?>
</div>
<?php
get_footer();
