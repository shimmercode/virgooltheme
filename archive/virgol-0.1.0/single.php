<?php
/**
 * Single post.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="vg-container vg-layout">
	<div class="vg-layout__primary">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'vg-entry' ); ?>>
				<header class="vg-entry__head">
					<h1 class="vg-entry__title"><?php the_title(); ?></h1>
					<div class="vg-entry__meta">
						<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						<span class="vg-entry__author"><?php echo esc_html( get_the_author() ); ?></span>
					</div>
				</header>

				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="vg-entry__media">
						<?php the_post_thumbnail( 'virgol-wide' ); ?>
					</figure>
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

				<footer class="vg-entry__foot">
					<?php
					$virgol_tags = get_the_tag_list( '', '' );

					if ( $virgol_tags ) {
						echo '<div class="vg-entry__tags">' . wp_kses_post( $virgol_tags ) . '</div>';
					}
					?>
				</footer>
			</article>

			<?php
			the_post_navigation(
				array(
					'prev_text' => '<span class="vg-postnav__label">' . esc_html__( 'Previous', 'virgol' ) . '</span><span class="vg-postnav__title">%title</span>',
					'next_text' => '<span class="vg-postnav__label">' . esc_html__( 'Next', 'virgol' ) . '</span><span class="vg-postnav__title">%title</span>',
					'class'     => 'vg-postnav',
				)
			);

			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		endwhile;
		?>
	</div>

	<?php get_sidebar(); ?>
</div>
<?php
get_footer();
