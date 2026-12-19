<?php
/**
 * Post card.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'vg-card vg-post-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="vg-post-card__media" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
			<?php the_post_thumbnail( 'virgol-card', array( 'loading' => 'lazy' ) ); ?>
		</a>
	<?php endif; ?>

	<div class="vg-post-card__body">
		<?php the_title( sprintf( '<h2 class="vg-post-card__title"><a href="%s" rel="bookmark">', esc_url( get_permalink() ) ), '</a></h2>' ); ?>

		<div class="vg-post-card__meta">
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
			<?php
			$virgol_categories = get_the_category_list( ', ' );

			if ( $virgol_categories ) {
				echo '<span class="vg-post-card__cats">' . wp_kses_post( $virgol_categories ) . '</span>';
			}
			?>
		</div>

		<div class="vg-post-card__excerpt">
			<?php the_excerpt(); ?>
		</div>

		<a class="vg-btn vg-btn--ghost" href="<?php the_permalink(); ?>">
			<?php esc_html_e( 'Read more', 'virgol' ); ?>
			<span class="screen-reader-text"><?php the_title(); ?></span>
		</a>
	</div>
</article>
