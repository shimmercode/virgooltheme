<?php
/**
 * VIRGOL — Homepage template.
 *
 * Renders the unified homepage stack (hero via Motion Slider, services
 * strip, category tiles, special offers with countdown, best sellers,
 * promo banners, new arrivals, brands) through the HomeSections engine.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="vgl-content" class="vgl-main" role="main">
	<?php
	/**
	 * Fires before the homepage sections (custom hero injection point).
	 */
	do_action( 'virgol/home/before_sections' );

	if ( class_exists( 'VIRGOL_Child\Render\HomeSections' ) ) {
		VIRGOL_Child\Render\HomeSections::render();
	} else {
		?>
		<section class="vgl-home__fallback vgl-container">
			<h1><?php esc_html_e( 'فروشگاه ویروگل', 'virgol' ); ?></h1>
			<a class="virgol-btn virgol-btn--primary" href="<?php echo esc_url( home_url( '/shop/' ) ); ?>"><?php esc_html_e( 'مشاهده فروشگاه', 'virgol' ); ?></a>
		</section>
		<?php
	}

	/**
	 * Fires after the homepage sections.
	 */
	do_action( 'virgol/home/after_sections' );
	?>
</main>
<?php
get_footer();
