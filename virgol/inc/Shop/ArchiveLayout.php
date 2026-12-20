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

		/*
		 * The results wrapper has to stay open across the product loop: it is the node
		 * the AJAX filter replaces. It is therefore closed right after the loop (before
		 * WooCommerce's pagination at 10) and the layout closes last.
		 */
		add_action( 'woocommerce_after_shop_loop', array( $this, 'close_results' ), 1 );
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
		/* Applied filters, each removable on its own, so one facet can be dropped without
		 * resetting the rest. Filled by the runtime; harmless when JavaScript is off. */
		echo '<div class="virgol-active-filters" data-virgol-active-filters aria-live="polite"></div>';
		echo '<div data-virgol-shop-results>';
	}

	/**
	 * Closes the results wrapper after the loop (pagination stays outside it).
	 */
	public function close_results(): void {
		echo '</div><!-- /[data-virgol-shop-results] -->';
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
		/*
		 * Counts come from WooCommerce's loop state (`wc_get_loop_prop`), which is what
		 * WooCommerce's own result count and pagination use. The main query is only a
		 * fallback for exotic templates.
		 */
		global $wp_query;

		$total    = (int) ( function_exists( 'wc_get_loop_prop' ) ? wc_get_loop_prop( 'total' ) : 0 );
		$per_page = (int) ( function_exists( 'wc_get_loop_prop' ) ? wc_get_loop_prop( 'per_page' ) : 0 );
		$current  = max( 1, (int) ( function_exists( 'wc_get_loop_prop' ) ? wc_get_loop_prop( 'current_page' ) : 1 ) );

		if ( $total <= 0 && isset( $wp_query->found_posts ) ) {
			$total = (int) $wp_query->found_posts;
		}

		if ( $per_page <= 0 ) {
			$per_page = (int) get_option( 'posts_per_page', 12 );
		}

		$first = $total > 0 ? ( ( $current - 1 ) * $per_page ) + 1 : 0;
		$last  = $total > 0 ? min( $total, $current * $per_page ) : 0;

		$count_text = sprintf(
			/* translators: 1: first item, 2: last item, 3: total items. */
			__( 'نمایش %1$s تا %2$s از %3$s محصول', 'virgol-child' ),
			virgol_fa_number( (string) $first ),
			virgol_fa_number( (string) $last ),
			virgol_fa_number( (string) $total )
		);

		ob_start();
		?>
		<div class="virgol-toolbar" data-virgol-toolbar>
			<span class="virgol-toolbar__count" data-virgol-toolbar-count data-total="<?php echo esc_attr( (string) $total ); ?>"><?php echo esc_html( $count_text ); ?></span>
			<div class="virgol-toolbar__actions">
				<div class="virgol-view-toggle" role="group" aria-label="<?php esc_attr_e( 'حالت نمایش', 'virgol-child' ); ?>">
					<button type="button" data-view="grid" class="is-active" title="<?php esc_attr_e( 'نمایش شبکه‌ای', 'virgol-child' ); ?>">
						<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M3 3h7v7H3V3Zm11 0h7v7h-7V3ZM3 14h7v7H3v-7Zm11 0h7v7h-7v-7Z"/></svg>
					</button>
					<button type="button" data-view="list" title="<?php esc_attr_e( 'نمایش فهرستی', 'virgol-child' ); ?>">
						<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M3 5h2v2H3V5Zm4 0h14v2H7V5ZM3 11h2v2H3v-2Zm4 0h14v2H7v-2ZM3 17h2v2H3v-2Zm4 0h14v2H7v-2Z"/></svg>
					</button>
				</div>
				<?php
				/*
				 * The URL wins: a refresh, a shared link or a back/forward step must show the
				 * ordering the visitor actually chose. WooCommerce's loop prop is the fallback.
				 */
				$ordering = isset( $_GET['orderby'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public archive state.
					? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					: ( function_exists( 'wc_get_loop_prop' ) ? (string) wc_get_loop_prop( 'orderby' ) : 'date' );

				if ( ! in_array( $ordering, array( 'date', 'popularity', 'rating', 'price', 'price-desc' ), true ) ) {
					$ordering = 'date';
				}
				?>
				<select data-virgol-sort aria-label="<?php esc_attr_e( 'ترتیب نمایش', 'virgol-child' ); ?>">
					<option value="date"<?php selected( 'date', $ordering ); ?>><?php esc_html_e( 'جدیدترین', 'virgol-child' ); ?></option>
					<option value="popularity"<?php selected( 'popularity', $ordering ); ?>><?php esc_html_e( 'محبوب‌ترین', 'virgol-child' ); ?></option>
					<option value="rating"<?php selected( 'rating', $ordering ); ?>><?php esc_html_e( 'بیشترین امتیاز', 'virgol-child' ); ?></option>
					<option value="price"<?php selected( 'price', $ordering ); ?>><?php esc_html_e( 'ارزان‌ترین', 'virgol-child' ); ?></option>
					<option value="price-desc"<?php selected( 'price-desc', $ordering ); ?>><?php esc_html_e( 'گران‌ترین', 'virgol-child' ); ?></option>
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
	/**
	 * Current filter state from the URL.
	 *
	 * Every facet reads itself back from the query string, so a refresh, a shared link or
	 * a back/forward navigation shows the same checked boxes the shopper left behind.
	 *
	 * @param string $key Query key.
	 * @return string
	 */
	private static function url_value( string $key ): string {
		if ( empty( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public filter state.
			return '';
		}

		$raw = wp_unslash( $_GET[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return is_array( $raw ) ? implode( ',', array_map( 'sanitize_title', $raw ) ) : sanitize_text_field( (string) $raw );
	}

	/**
	 * Whether a slug is part of a comma separated URL value.
	 *
	 * @param string $list Comma separated value.
	 * @param string $slug Slug.
	 */
	private static function url_has( string $list, string $slug ): bool {
		return '' !== $list && in_array( $slug, array_map( 'trim', explode( ',', $list ) ), true );
	}

	/**
	 * Whether an attribute term is selected in the URL (`attributes[pa_color][]=…`).
	 *
	 * @param string $taxonomy Attribute taxonomy.
	 * @param string $slug     Term slug.
	 */
	private static function url_has_attribute( string $taxonomy, string $slug ): bool {
		if ( empty( $_GET['attributes'][ $taxonomy ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}

		$terms = (array) wp_unslash( $_GET['attributes'][ $taxonomy ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return in_array( $slug, array_map( 'sanitize_title', $terms ), true );
	}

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
			<?php $cat_state = self::url_value( 'categories' ); ?>
			<div class="virgol-filter-group" data-virgol-facet="categories">
				<div class="virgol-filter-title"><?php esc_html_e( 'دسته‌بندی', 'virgol-child' ); ?>
					<button type="button" class="virgol-filter-clear" data-virgol-clear="categories" hidden><?php esc_html_e( 'پاک کردن', 'virgol-child' ); ?></button>
				</div>
				<ul class="virgol-filter-cats">
					<?php
					if ( ! is_wp_error( $categories ) ) {
						foreach ( $categories as $cat ) {
							$slug  = ( $cat instanceof \WP_Term ) ? $cat->slug : '';
							$name  = ( $cat instanceof \WP_Term ) ? $cat->name : '';
							$count = ( $cat instanceof \WP_Term ) ? (int) $cat->count : 0;
							printf(
								'<li><label><input type="checkbox" data-virgol-cat="%1$s"%4$s /> <span>%2$s</span> <small>(%3$s)</small></label></li>',
								esc_attr( $slug ),
								esc_html( $name ),
								esc_html( virgol_fa_number( (string) $count ) ),
								self::url_has( $cat_state, $slug ) ? ' checked' : ''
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

			<div class="virgol-filter-group" data-virgol-facet="stock">
				<div class="virgol-filter-title"><?php esc_html_e( 'وضعیت', 'virgol-child' ); ?>
					<button type="button" class="virgol-filter-clear" data-virgol-clear="stock" hidden><?php esc_html_e( 'پاک کردن', 'virgol-child' ); ?></button>
				</div>
				<label class="virgol-filter-check"><input type="checkbox" data-virgol-filter="in_stock"<?php checked( '1', self::url_value( 'in_stock' ) ); ?> /> <?php esc_html_e( 'فقط کالاهای موجود', 'virgol-child' ); ?></label>
				<label class="virgol-filter-check"><input type="checkbox" data-virgol-filter="on_sale"<?php checked( '1', self::url_value( 'on_sale' ) ); ?> /> <?php esc_html_e( 'فقط کالاهای تخفیف‌دار', 'virgol-child' ); ?></label>
			</div>

			<?php
			/* Brands: WooCommerce's own product_brand taxonomy, when the store uses it. */
			if ( taxonomy_exists( 'product_brand' ) ) {
				$brands = get_terms(
					array(
						'taxonomy'   => 'product_brand',
						'hide_empty' => true,
						'number'     => 12,
					)
				);

				if ( ! is_wp_error( $brands ) && $brands ) {
					$brand_state = self::url_value( 'brands' );
					echo '<div class="virgol-filter-group" data-virgol-facet="brands">';
					echo '<div class="virgol-filter-title">' . esc_html__( 'برند', 'virgol-child' );
					echo '<button type="button" class="virgol-filter-clear" data-virgol-clear="brands" hidden>' . esc_html__( 'پاک کردن', 'virgol-child' ) . '</button>';
					echo '</div><ul class="virgol-filter-cats">';

					foreach ( $brands as $brand ) {
						printf(
							'<li><label><input type="checkbox" data-virgol-brand="%1$s"%3$s /> <span>%2$s</span></label></li>',
							esc_attr( $brand->slug ),
							esc_html( $brand->name ),
							self::url_has( $brand_state, (string) $brand->slug ) ? ' checked' : ''
						);
					}

					echo '</ul></div>';
				}
			}

			$rating_state = self::url_value( 'rating_min' );
			?>
			<div class="virgol-filter-group" data-virgol-facet="rating">
				<div class="virgol-filter-title"><?php esc_html_e( 'امتیاز', 'virgol-child' ); ?>
					<button type="button" class="virgol-filter-clear" data-virgol-clear="rating" hidden><?php esc_html_e( 'پاک کردن', 'virgol-child' ); ?></button>
				</div>
				<?php foreach ( array( 4, 3, 2, 1 ) as $stars ) : ?>
					<label class="virgol-filter-check">
						<input type="radio" name="rating_min" value="<?php echo esc_attr( (string) $stars ); ?>" data-virgol-filter="rating_min"<?php checked( (string) $stars, $rating_state ); ?> />
						<?php echo esc_html( sprintf( /* translators: %s: star count. */ __( '%s ستاره و بیشتر', 'virgol-child' ), virgol_fa_number( (string) $stars ) ) ); ?>
					</label>
				<?php endforeach; ?>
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

					echo '<div class="virgol-filter-group" data-virgol-attr-group="' . esc_attr( $taxonomy ) . '" data-virgol-facet="' . esc_attr( $taxonomy ) . '">';
					echo '<div class="virgol-filter-title">' . esc_html( $attr->attribute_label ?? $taxonomy );
					echo '<button type="button" class="virgol-filter-clear" data-virgol-clear="' . esc_attr( $taxonomy ) . '" hidden>' . esc_html__( 'پاک کردن', 'virgol-child' ) . '</button>';
					echo '</div>';
					echo '<ul class="virgol-filter-cats">';
					foreach ( $terms as $term ) {
						$is_color = (bool) preg_match( '/^[0-9a-f]{6}$/i', (string) $term->slug );
						printf(
							'<li><label%3$s><input type="checkbox" data-virgol-attr="%1$s"%4$s /> <span>%2$s</span></label></li>',
							esc_attr( $term->slug ),
							esc_html( $term->name ),
							$is_color ? ' class="virgol-filter-swatch" style="--vgl-swatch-color:#' . esc_attr( (string) $term->slug ) . '"' : '',
							self::url_has_attribute( $taxonomy, (string) $term->slug ) ? ' checked' : ''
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
