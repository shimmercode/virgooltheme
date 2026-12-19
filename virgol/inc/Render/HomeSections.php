<?php
/**
 * VIRGOL Child - Homepage sections engine (VGL-015/042).
 *
 * Renders the VIRGOL homepage: hero (Motion Slider), services strip,
 * category tiles, special-offer carousel with countdown, best sellers,
 * promo banners, new arrivals and brands. All data comes from live
 * WooCommerce queries (official wc_get_products / WP_Term_Query) and the
 * unified CardRenderer of virgol-visual-builder; every dependency has a
 * graceful local fallback (isolation law).
 *
 * @package VIRGOL_Child\Render
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Render;

use WC_Product_Query;

defined( 'ABSPATH' ) || exit;

/**
 * Homepage sections renderer.
 */
final class HomeSections {

	/**
	 * Renders the full homepage stack.
	 */
	public static function render(): void {
		self::hero();
		self::usp_strip();
		self::category_tiles();
		self::special_offers();
		self::best_sellers();
		self::promo_banners();
		self::new_arrivals();
		self::brands_strip();
	}

	/**
	 * Hero: published Motion Slider, else static gradient hero.
	 */
	private static function hero(): void {
		echo '<section class="vgl-home__hero">';

		if ( class_exists( 'VGL\MotionSlider\Render\Renderer' ) ) {
			$slider_id = self::first_slider_id();

			if ( $slider_id > 0 ) {
				echo \VGL\MotionSlider\Render\Renderer::render( $slider_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderer escapes.
				echo '</section>';

				return;
			}
		}

		// Static fallback hero (identity preserved even without the slider module).
		?>
		<div class="vgl-hero-static vgl-container">
			<div class="vgl-hero-static__box">
				<span class="vgl-hero-static__eyebrow"><?php esc_html_e( 'تخفیف‌های پایان فصل', 'virgol-child' ); ?></span>
				<h2><?php esc_html_e( 'فروش ویژه ویروگل تا ۴۰٪ تخفیف', 'virgol-child' ); ?></h2>
				<p><?php esc_html_e( 'کالای دیجیتال، مد و پوشاک، خانه و آشپزخانه — ضمانت اصالت و ارسال سریع', 'virgol-child' ); ?></p>
				<a class="virgol-btn virgol-btn--primary" href="<?php echo esc_url( home_url( '/shop/' ) ); ?>"><?php esc_html_e( 'مشاهده فروشگاه', 'virgol-child' ); ?></a>
			</div>
		</div>
		<?php
		echo '</section>';
	}

	/**
	 * USP strip under the hero.
	 */
	private static function usp_strip(): void {
		?>
		<section class="vgl-home__usp">
			<div class="vgl-container">
				<div class="vgl-usp">
					<span class="vgl-usp__item"><b><?php esc_html_e( 'ضمانت اصالت کالا', 'virgol-child' ); ?></b><?php esc_html_e( 'هزاران کالای اورجینال', 'virgol-child' ); ?></span>
					<span class="vgl-usp__sep" aria-hidden="true"></span>
					<span class="vgl-usp__item"><b><?php esc_html_e( 'ارسال رایگان', 'virgol-child' ); ?></b><?php esc_html_e( 'سفارش‌های بالای ۵۰۰ هزار تومان', 'virgol-child' ); ?></span>
					<span class="vgl-usp__sep" aria-hidden="true"></span>
					<span class="vgl-usp__item"><b><?php esc_html_e( 'پرداخت امن', 'virgol-child' ); ?></b><?php esc_html_e( 'درگاه‌های معتبر بانکی', 'virgol-child' ); ?></span>
					<span class="vgl-usp__sep" aria-hidden="true"></span>
					<span class="vgl-usp__item"><b><?php esc_html_e( 'کیف پول ویروگل', 'virgol-child' ); ?></b><?php esc_html_e( 'برداشت و شارژ آنی، امتیاز باشگاه مشتریان', 'virgol-child' ); ?></span>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Category tiles (top product categories with real counts).
	 */
	private static function category_tiles(): void {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'parent'     => 0,
				'number'     => 6,
				'orderby'    => 'menu_order',
			)
		);

		if ( is_wp_error( $terms ) || ! $terms ) {
			return;
		}

		$gradients = array( '#0f5ef7', '#7c3aed', '#0891b2', '#16a34a', '#d97706', '#e11d48' );
		?>
		<section class="vgl-home__section vgl-home__categories">
			<div class="vgl-container">
				<div class="vgl-section-head">
					<h2><?php esc_html_e( 'خرید بر اساس دسته‌بندی', 'virgol-child' ); ?></h2>
					<a class="vgl-section-head__link" href="<?php echo esc_url( home_url( '/shop/' ) ); ?>"><?php esc_html_e( 'همه دسته‌ها', 'virgol-child' ); ?></a>
				</div>
				<div class="vgl-catgrid">
					<?php $i = 0; ?>
					<?php foreach ( $terms as $term ) : ?>
						<?php $img = self::term_image_url( $term->term_id ); ?>
						<a class="vgl-catgrid__tile" href="<?php echo esc_url( (string) get_term_link( $term ) ); ?>" style="--tile-accent:<?php echo esc_attr( $gradients[ $i % 6 ] ); ?>">
							<span class="vgl-catgrid__thumb">
								<?php if ( $img ) : ?>
									<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $term->name ); ?>" loading="lazy" />
								<?php else : ?>
									<svg viewBox="0 0 48 48" width="44" height="44" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" d="M10 14h28v26H10zM18 14a6 6 0 1 1 12 0"/></svg>
								<?php endif; ?>
							</span>
							<span class="vgl-catgrid__name"><?php echo esc_html( $term->name ); ?></span>
							<span class="vgl-catgrid__count"><?php echo esc_html( Chrome::fa_num( (string) $term->count ) ); ?> <?php esc_html_e( 'محصول', 'virgol-child' ); ?></span>
						</a>
					<?php $i++; endforeach; ?>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Special offers: on-sale products + countdown + coupon note.
	 */
	private static function special_offers(): void {
		$products = self::query_products(
			array(
				'limit'    => 4,
				'orderby'  => 'popularity',
				'billing'  => false,
			)
		);
		$products = array_values( array_filter( $products, static fn ( $p ) => $p->is_on_sale() ) );

		if ( ! $products ) {
			return;
		}

		$deadline = gmdate( 'Y-m-d\TH:i:s', strtotime( '+3 days' ) );
		?>
		<section class="vgl-home__section vgl-home__offers">
			<div class="vgl-container">
				<div class="vgl-offerbar">
					<div class="vgl-offerbar__head">
						<span class="vgl-offerbar__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="22" height="22"><path fill="currentColor" d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z"/></svg>
						</span>
						<h2><?php esc_html_e( 'پیشنهاد شگفت‌انگیز', 'virgol-child' ); ?></h2>
						<div class="vgl-countdown" data-virgol-countdown="<?php echo esc_attr( $deadline ); ?>" dir="ltr" aria-label="<?php esc_attr_e( 'زمان باقی‌مانده', 'virgol-child' ); ?>">
							<span data-cd="d">۰۰</span><i>:</i><span data-cd="h">۰۰</span><i>:</i><span data-cd="m">۰۰</span><i>:</i><span data-cd="s">۰۰</span>
						</div>
					</div>
					<a class="vgl-section-head__link" href="<?php echo esc_url( home_url( '/shop/?on_sale=1' ) ); ?>"><?php esc_html_e( 'مشاهده همه', 'virgol-child' ); ?></a>
				</div>
				<div class="vgl-grid vgl-grid--4"><?php self::cards( $products, 'bold' ); ?></div>
			</div>
		</section>
		<?php
	}

	/**
	 * Best sellers grid.
	 */
	private static function best_sellers(): void {
		$products = self::query_products(
			array(
				'limit'   => 8,
				'orderby' => 'popularity',
			)
		);

		if ( ! $products ) {
			return;
		}

		?>
		<section class="vgl-home__section">
			<div class="vgl-container">
				<div class="vgl-section-head">
					<h2><?php esc_html_e( 'پرفروش‌ترین‌ها', 'virgol-child' ); ?></h2>
					<a class="vgl-section-head__link" href="<?php echo esc_url( home_url( '/shop/?orderby=popularity' ) ); ?>"><?php esc_html_e( 'مشاهده همه', 'virgol-child' ); ?></a>
				</div>
				<div class="vgl-grid vgl-grid--4"><?php self::cards( $products ); ?></div>
			</div>
		</section>
		<?php
	}

	/**
	 * Promo banners (2 wide cards).
	 */
	private static function promo_banners(): void {
		?>
		<section class="vgl-home__section">
			<div class="vgl-container vgl-promos">
				<a class="vgl-promo vgl-promo--a" href="<?php echo esc_url( home_url( '/product-category/digital/' ) ); ?>">
					<span class="vgl-promo__tag"><?php esc_html_e( 'کالای دیجیتال', 'virgol-child' ); ?></span>
					<span class="vgl-promo__title"><?php esc_html_e( 'گوشی و لپ‌تاپ با گارانتی رسمی', 'virgol-child' ); ?></span>
					<span class="vgl-promo__cta"><?php esc_html_e( 'خرید کنید', 'virgol-child' ); ?></span>
				</a>
				<a class="vgl-promo vgl-promo--b" href="<?php echo esc_url( home_url( '/my-account/virgol-wallet/' ) ); ?>">
					<span class="vgl-promo__tag"><?php esc_html_e( 'باشگاه مشتریان', 'virgol-child' ); ?></span>
					<span class="vgl-promo__title"><?php esc_html_e( 'با هر خرید، امتیاز و اعتبار کیف پول بگیرید', 'virgol-child' ); ?></span>
					<span class="vgl-promo__cta"><?php esc_html_e( 'اطلاعات بیشتر', 'virgol-child' ); ?></span>
				</a>
			</div>
		</section>
		<?php
	}

	/**
	 * New arrivals grid.
	 */
	private static function new_arrivals(): void {
		$products = self::query_products(
			array(
				'limit'   => 8,
				'orderby' => 'date',
			)
		);

		if ( ! $products ) {
			return;
		}

		?>
		<section class="vgl-home__section">
			<div class="vgl-container">
				<div class="vgl-section-head">
					<h2><?php esc_html_e( 'جدیدترین محصولات', 'virgol-child' ); ?></h2>
					<a class="vgl-section-head__link" href="<?php echo esc_url( home_url( '/shop/?orderby=date' ) ); ?>"><?php esc_html_e( 'مشاهده همه', 'virgol-child' ); ?></a>
				</div>
				<div class="vgl-grid vgl-grid--4"><?php self::cards( $products ); ?></div>
			</div>
		</section>
		<?php
	}

	/**
	 * Brand strip (text badges from product attributes `brand`/`pa_brand`).
	 */
	private static function brands_strip(): void {
		$taxonomy = taxonomy_exists( 'pa_brand' ) ? 'pa_brand' : ( taxonomy_exists( 'brand' ) ? 'brand' : '' );

		if ( '' === $taxonomy ) {
			return;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'number'     => 10,
			)
		);

		if ( is_wp_error( $terms ) || ! $terms ) {
			return;
		}

		?>
		<section class="vgl-home__section vgl-home__brands">
			<div class="vgl-container">
				<h2 class="vgl-brands__title"><?php esc_html_e( 'برندهای محبوب در ویروگل', 'virgol-child' ); ?></h2>
				<div class="vgl-brands__row">
					<?php foreach ( $terms as $term ) : ?>
						<a class="vgl-brand" href="<?php echo esc_url( (string) get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Renders a row of product cards through the unified CardRenderer.
	 *
	 * @param array<int, \WC_Product> $products Products.
	 * @param string                  $preset   Card preset.
	 */
	private static function cards( array $products, string $preset = 'default' ): void {
		if ( class_exists( 'VIRGOL\VisualBuilder\Product\CardRenderer' ) ) {
			$renderer = new \VIRGOL\VisualBuilder\Product\CardRenderer();

			foreach ( $products as $product ) {
				echo $renderer->render( $product, array( 'preset' => $preset ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- unified renderer escapes.
			}

			return;
		}

		// Local fallback card (only when visual-builder is deactivated).
		foreach ( $products as $product ) {
			?>
			<article class="virgol-product-card">
				<a class="virgol-card-image" href="<?php echo esc_url( (string) $product->get_permalink() ); ?>">
					<?php echo $product->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Woo escaping. ?>
				</a>
				<div class="virgol-card-body">
					<h3 class="virgol-card-title"><a href="<?php echo esc_url( (string) $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
					<span class="virgol-card-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
				</div>
			</article>
			<?php
		}
	}

	/**
	 * Live WooCommerce product query (official WC_Product_Query, HPOS-safe).
	 *
	 * @param array<string, mixed> $args Args.
	 * @return array<int, \WC_Product>
	 */
	private static function query_products( array $args ): array {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array();
		}

		$query_args = array(
			'limit'   => isset( $args['limit'] ) ? (int) $args['limit'] : 8,
			'status'  => 'publish',
			'orderby' => isset( $args['orderby'] ) ? (string) $args['orderby'] : 'date',
			'order'   => 'DESC',
			'return'  => 'objects',
		);

		$products = wc_get_products( $query_args );

		return is_array( $products ) ? $products : array();
	}

	/**
	 * First published Motion Slider id, or 0.
	 */
	private static function first_slider_id(): int {
		$posts = get_posts(
			array(
				'post_type'      => 'virgol_slider',
				'posts_per_page' => 1,
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		return is_array( $posts ) && isset( $posts[0] ) ? (int) $posts[0] : 0;
	}

	/**
	 * Category thumbnail URL (WoodMart meta or Woo term thumbnail), else ''.
	 *
	 * @param int $term_id Term id.
	 */
	private static function term_image_url( int $term_id ): string {
		$attachment_id = 0;

		if ( taxonomy_exists( 'product_cat' ) ) {
			$attachment_id = (int) get_term_meta( $term_id, 'thumbnail_id', true );
		}

		if ( $attachment_id <= 0 ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'woocommerce_thumbnail' );

		return is_string( $url ) ? $url : '';
	}
}
