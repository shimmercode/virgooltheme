<?php
/**
 * VIRGOL — 404 template.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="vgl-content" class="vgl-main vgl-container" role="main">
	<section class="vgl-404">
		<div class="vgl-404__code">۴۰۴</div>
		<h1><?php esc_html_e( 'صفحه مورد نظر یافت نشد', 'virgol' ); ?></h1>
		<p><?php esc_html_e( 'ممکن است نشانی را اشتباه وارد کرده باشید یا این صفحه حذف شده باشد.', 'virgol' ); ?></p>
		<div class="vgl-404__actions">
			<a class="virgol-btn virgol-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحه اصلی', 'virgol' ); ?></a>
			<a class="virgol-btn virgol-btn--outline" href="<?php echo esc_url( home_url( '/shop/' ) ); ?>"><?php esc_html_e( 'فروشگاه', 'virgol' ); ?></a>
		</div>
		<div class="vgl-404__search"><?php get_search_form(); ?></div>
	</section>
</main>
<?php
get_footer();
