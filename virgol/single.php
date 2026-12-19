<?php
/**
 * VIRGOL — Single blog post template.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

get_header();

if ( class_exists( 'VIRGOL_Child\Render\Chrome' ) ) {
	VIRGOL_Child\Render\Chrome::page_title_band();
}
?>
<main id="vgl-content" class="vgl-main vgl-container" role="main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'vgl-single' ); ?>>
			<h1 class="vgl-single__title"><?php the_title(); ?></h1>
			<div class="vgl-single__meta"><?php echo esc_html( get_the_date() ); ?></div>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="vgl-single__thumb"><?php the_post_thumbnail( 'large' ); ?></figure>
			<?php endif; ?>
			<div class="vgl-single__content"><?php the_content(); ?></div>
		</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
	?>
</main>
<?php
get_footer();
