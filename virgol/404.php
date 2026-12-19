<?php
/**
 * 404 page.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="vg-container vg-page vg-page--404">
	<div class="vg-empty">
		<p class="vg-empty__code" aria-hidden="true">404</p>
		<h1 class="vg-empty__title"><?php esc_html_e( 'Page not found', 'virgol' ); ?></h1>
		<p class="vg-empty__text">
			<?php esc_html_e( 'The page you were looking for has moved or never existed. Try a search instead.', 'virgol' ); ?>
		</p>
		<?php get_search_form(); ?>
		<p>
			<a class="vg-btn vg-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php esc_html_e( 'Back to home', 'virgol' ); ?>
			</a>
		</p>
	</div>
</div>
<?php
get_footer();
