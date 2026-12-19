<?php
/**
 * VIRGOL — Shop archive layout.
 *
 * Renders the storefront archive experience: filters sidebar (categories,
 * price range, stock, sale, attributes), toolbar (count, sort, view
 * toggle) and the results wrapper consumed by virgol-shop.js. Wire via
 * official WooCommerce hooks; every control carries data-attributes the
 * shop runtime reads.
 *
 * @package VIRGOL_Child\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Archive layout service.
 */
final class ArchiveLayout {

	/**
	 * Registers hooks.
	 */
	public function register(): void {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return;
		}

		add_action( 'woocommerce_before_shop_loop', array( $this, 'open_layout' ), 1 );
		add_action( 'woocommerce_before_shop_loop', array( $this, 'before_loop_close' ), 98 );
		add_action( 'woocommerce_after_shop_loop', array( $this, 'after_loop_open' ), 1 );
		add_action( 'woocommerce_after_shop_loop', array( $this, 'close_layout' ), 99 );

		// Replace the default Woo count/ordering with the VIRGOL toolbar.
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 30 );
	}

	/**
	 * Frontend assets for the archive (filters + toolbar interactions ship
	 * in virgol-shop.js; the sheet covers the layout).
	 */
	public function enqueue(): void {
		if ( ! ( is_shop() || is_product_taxonomy() ) ) {
			return;
		}

		$file = VIRGOL_CHILD_DIR . 'assets/css/virgol-shop.css';

		if ( is_file( $file ) ) {
			wp_enqueue_style(
				'virgol-shop',
				VIRGOL_CHILD_URL . 'assets/css/virgol-shop.css',
				/*
				 * Depend on the WooCommerce sheet only when that handle is registered;
				 * otherwise fall back to the chrome sheet. A theme must never enqueue
				 * a dependency that does not exist (WP 6.9 warns, and WP 7+ will treat
				 * it as a broken asset).
				 */
				wp_style_is( 'virgol-woo', 'registered' ) ? array( 'virgol-woo' ) : array( 'virgol-chrome' ),
				(string) filemtime( $file )
			);
		}

		$js = VIRGOL_CHILD_DIR . 'assets/js/virgol-shop.js';

		if ( is_file( $js ) ) {
			wp_enqueue_script(
				'virgol-shop',
				VIRGOL_CHILD_URL . 'assets/js/virgol-shop.js',
				array(),
				(string) filemtime( $js ),
				true
			);
		}
	}

	/**
	 * Opens the archive layout: filters sidebar + main column + toolbar.
	 */
	public function open_layout(): void {
		$wide = (bool) apply_filters( 'virgol/shop/layout_wide', false );

		echo '<div class="virgol-shop-layout' . ( $wide ? ' virgol-shop-layout--wide' : '' ) . '">';

		if ( ! $wide ) {
			echo '<aside class="virgol-shop-aside" data-virgol-filters aria-label="' . esc_attr__( 'فیلتر محصولات', 'virgol-child' ) . '">';
			echo self::filters_markup();
			echo '</aside>';
		}

		echo '<div class="virgol-shop-main">';
		echo self::toolbar_markup();
		echo '<div data-virgol-shop-results>';
	}

	/**
	 * Closes the results wrapper right before the loop starts.
	 */
	public function before_loop_close(): void {
		echo '</div><!-- /data-virgol-shop-results open -->';
	}

	/**
	 * Reopens the results wrapper after the loop (pagination area stays
	 * outside the AJAX-replaced node).
	 */
	public function after_loop_open(): void {
		echo '<!-- virgol:results-closed -->';
	}

	/**
	 * Closes the archive layout.
	 */
	public function close_layout(): void {
		echo '</div><!-- /.virgol-shop-main -->';
		echo '</div><!-- /.virgol-shop-layout -->';
	}

	/**
	 * Toolbar markup: result count, sort select, view toggle.
	 *
	 * @return string
	 */
	public static function toolbar_markup(): string {
		$count  = 0;
		$queried = get_queried_object();

		if ( function_exists( 'wc_get_products' ) ) {
			$count = (int) wc_get_products(
				array(
					'status'  => 'publish',
					'limit'   => -1,
					'return'  => 'ids',
					'category' => ( isset( $queried->slug ) && isset( $queried->taxonomy ) && 'product_cat' === $queried->taxonomy ) ? array( $queried->slug ) : array(),
				)
			) ? 0 : 0;
		}

		// Prefer the main query count when available (matches Woo pagination).
		global $wp_query;
		if ( isset( $wp_query->found_posts ) && $wp_query->found_posts > 0 ) {
			$count = (int) $wp_query->found_posts;
		}

		ob_start();
		?>
		<div class="virgol-toolbar" data-virgol-toolbar>
			<span class="virgol-toolbar__count" data-virgol-toolbar-count><?php echo esc_html( virgol_fa_number( (string) $count ) ); ?> <?php esc_html_e( 'محصول', 'virgol-child' ); ?></span>
			<div class="virgol-toolbar__actions">
				<div class="virgol-view-toggle" role="group" aria-label="<?php esc_attr_e( 'حالت نمایش', 'virgol-child' ); ?>">
					<button type="button" data-view="grid" class="is-active" title="<?php esc_attr_e( 'نمایش شبکه‌ای', 'virgol-child' ); ?>">
						<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M3 3h7v7H3V3Zm11 0h7v7h-7V3ZM3 14h7v7H3v-7Zm11 0h7v7h-7v-7Z"/></svg>
					</button>
					<button type="button" data-view="list" title="<?php esc_attr_e( 'نمایش فهرستی', 'virgol-child' ); ?>">
						<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M3 5h2v2H3V5Zm4 0h14v2H7V5ZM3 11h2v2H3v-2Zm4 0h14v2H7v-2ZM3 17h2v2H3v-2Zm4 0h14v2H7v-2Z"/></svg>
					</button>
				</div>
				<select data-virgol-sort aria-label="<?php esc_attr_e( 'ترتیب نمایش', 'virgol-child' ); ?>">
					<option value="date"><?php esc_html_e( 'جدیدترین', 'virgol-child' ); ?></option>
					<option value="popularity"><?php esc_html_e( 'محبوب‌ترین', 'virgol-child' ); ?></option>
					<option value="rating"><?php esc_html_e( 'بیشترین امتیاز', 'virgol-child' ); ?></option>
					<option value="price"><?php esc_html_e( 'ارزان‌ترین', 'virgol-child' ); ?></option>
					<option value="price-desc"><?php esc_html_e( 'گران‌ترین', 'virgol-child' ); ?></option>
				</select>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Filters markup: categories, price, stock/sale, attributes.
	 *
	 * @return string
	 */
	public static function filters_markup(): string {
		ob_start();
		?>
		<div class="virgol-shop-filters">
			<div class="virgol-filter-head">
				<span><?php esc_html_e( 'فیلترها', 'virgol-child' ); ?></span>
				<button type="button" class="virgol-filter-reset" data-virgol-filter-reset><?php esc_html_e( 'حذف فیلترها', 'virgol-child' ); ?></button>
			</div>

			<?php
			$categories = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => false,
					'parent'     => 0,
					'orderby'    => 'menu_order',
					'number'     => 12,
				)
			);

			$price_min = '';
			$price_max = '';

			if ( ! empty( $_GET['price_min'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public filter state.
				$price_min = sanitize_text_field( wp_unslash( $_GET['price_min'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
			if ( ! empty( $_GET['price_max'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$price_max = sanitize_text_field( wp_unslash( $_GET['price_max'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
			?>
			<div class="virgol-filter-group">
				<div class="virgol-filter-title"><?php esc_html_e( 'دسته‌بندی', 'virgol-child' ); ?></div>
				<ul class="virgol-filter-cats">
					<?php
					if ( ! is_wp_error( $categories ) ) {
						foreach ( $categories as $cat ) {
							$slug  = ( $cat instanceof \WP_Term ) ? $cat->slug : '';
							$name  = ( $cat instanceof \WP_Term ) ? $cat->name : '';
							$count = ( $cat instanceof \WP_Term ) ? (int) $cat->count : 0;
							printf(
								'<li><label><input type="checkbox" data-virgol-cat="%1$s" /> <span>%2$s</span> <small>(%3$s)</small></label></li>',
								esc_attr( $slug ),
								esc_html( $name ),
								esc_html( virgol_fa_number( (string) $count ) )
							);
						}
					}
					?>
				</ul>
			</div>

			<div class="virgol-filter-group">
				<div class="virgol-filter-title"><?php esc_html_e( 'محدوده قیمت (تومان)', 'virgol-child' ); ?></div>
				<div class="virgol-filter-price">
					<input type="number" inputmode="numeric" min="0" placeholder="از" data-virgol-filter="price_min" value="<?php echo esc_attr( $price_min ); ?>" />
					<input type="number" inputmode="numeric" min="0" placeholder="تا" data-virgol-filter="price_max" value="<?php echo esc_attr( $price_max ); ?>" />
				</div>
			</div>

			<div class="virgol-filter-group">
				<div class="virgol-filter-title"><?php esc_html_e( 'وضعیت', 'virgol-child' ); ?></div>
				<label class="virgol-filter-check"><input type="checkbox" data-virgol-filter="in_stock" /> <?php esc_html_e( 'فقط کالاهای موجود', 'virgol-child' ); ?></label>
				<label class="virgol-filter-check"><input type="checkbox" data-virgol-filter="on_sale" /> <?php esc_html_e( 'فقط کالاهای تخفیف‌دار', 'virgol-child' ); ?></label>
			</div>

			<?php
			$attributes = wc_get_attribute_taxonomies();

			if ( ! empty( $attributes ) ) {
				foreach ( $attributes as $attr ) {
					$taxonomy = 'pa_' . ( $attr->attribute_name ?? '' );
					$terms    = get_terms(
						array(
							'taxonomy'   => $taxonomy,
							'hide_empty' => true,
							'number'     => 10,
						)
					);

					if ( is_wp_error( $terms ) || ! $terms ) {
						continue;
					}

					echo '<div class="virgol-filter-group" data-virgol-attr-group="' . esc_attr( $taxonomy ) . '">';
					echo '<div class="virgol-filter-title">' . esc_html( $attr->attribute_label ?? $taxonomy ) . '</div>';
					echo '<ul class="virgol-filter-cats">';
					foreach ( $terms as $term ) {
						printf(
							'<li><label><input type="checkbox" data-virgol-attr="%1$s" /> <span>%2$s</span></label></li>',
							esc_attr( $term->slug ),
							esc_html( $term->name )
						);
					}
					echo '</ul></div>';
				}
			}
			?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
