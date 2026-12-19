<?php
/**
 * VIRGOL — Static page template.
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
		<article <?php post_class( 'vgl-page' ); ?>>
			<?php the_content(); ?>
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
