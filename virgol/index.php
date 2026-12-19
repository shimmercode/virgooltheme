<?php
/**
 * VIRGOL — Blog index (fallback listing template).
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
	<?php if ( have_posts() ) : ?>
		<div class="vgl-post-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'vgl-post-card' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a class="vgl-post-card__thumb" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'virgol-card' ); ?></a>
					<?php endif; ?>
					<div class="vgl-post-card__body">
						<h2 class="vgl-post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="vgl-post-card__meta"><?php echo esc_html( get_the_date() ); ?></div>
						<p class="vgl-post-card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
						<a class="virgol-btn virgol-btn--ghost" href="<?php the_permalink(); ?>"><?php esc_html_e( 'ادامه مطلب', 'virgol' ); ?></a>
					</div>
				</article>
				<?php
			endwhile;
			?>
		</div>
		<nav class="vgl-pagination" aria-label="<?php esc_attr_e( 'صفحه‌بندی', 'virgol' ); ?>">
			<?php
			the_posts_pagination(
				array(
					'prev_text' => '&rsaquo;',
					'next_text' => '&lsaquo;',
				)
			);
			?>
		</nav>
	<?php else : ?>
		<section class="vgl-empty">
			<h1><?php esc_html_e( 'مطلبی یافت نشد', 'virgol' ); ?></h1>
			<p><?php esc_html_e( 'هنوز محتوایی در این بخش منتشر نشده است.', 'virgol' ); ?></p>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
