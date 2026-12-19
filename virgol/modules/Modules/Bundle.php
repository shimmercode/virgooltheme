<?php
/**
 * VIRGOL Modules - Smart product bundle (VGL-067).
 *
 * DESIGN DECISION (cart integration): bundle children are NOT physically
 * added to the cart during `woocommerce_before_calculate_totals`. Re-adding
 * children through WC()->cart->add_to_cart() inside a recalc pass is
 * fragile (recalc runs on every totals pass, causing double-adds and
 * recursion). Instead this module uses the deterministic
 * "display + main-product discount" model:
 *
 *  - the product page lists bundle children (quantities from the
 *    `_virgol_bundle_items` meta) under the add-to-cart form;
 *  - when the module setting `bundle_discount_percent` > 0, the MAIN
 *    product's cart price is reduced through `set_price()` derived from a
 *    base price captured ONCE at add-to-cart (`virgol_bundle_base_price`
 *    cart item data) - every recalc recomputes from the same immutable
 *    base, so the operation is idempotent and never compounds;
 *  - related products include bundle siblings (cross-sell boost).
 *
 * Brand landing: registers the `virgol_brand` product taxonomy IF the repo
 * has not registered it anywhere (SearchEngine references it but no module
 * registers it) and adds a minimal `brand_id` query var for archive
 * filtering.
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Bundle module.
 */
final class Bundle implements ModuleInterface {

	/**
	 * Product meta: array<int, int> product_id => qty.
	 */
	public const META_ITEMS = '_virgol_bundle_items';

	/**
	 * Cart item flag: main bundle product.
	 */
	public const CART_FLAG_MAIN = 'virgol_bundle_main';

	/**
	 * Cart item data: immutable base price of the main product.
	 */
	public const CART_KEY_BASE = 'virgol_bundle_base_price';

	/**
	 * Discount percent option.
	 */
	public const OPTION_DISCOUNT = 'virgol_bundle_discount_percent';

	/**
	 * Brand taxonomy slug (shared with SearchEngine lookups).
	 */
	public const TAX_BRAND = 'virgol_brand';

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'bundle';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'باندل هوشمند و برند', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'تعریف باندل محصول با تعداد فرزندان، نمایش محتویات باندل، تخفیف پایدار روی محصول اصلی، تقویت محصولات مرتبط و تاکسونومی برند.', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function package(): string {
		return 'modules';
	}

	/**
	 * {@inheritDoc}
	 */
	public function version(): string {
		return VIRGOL_MODULES_VERSION;
	}

	/**
	 * {@inheritDoc}
	 */
	public function dependencies(): array {
		return array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_active(): bool {
		if ( ! function_exists( 'virgol' ) ) {
			return true;
		}

		try {
			return virgol()->modules()->is_active( $this->id() );
		} catch ( \Throwable $e ) {
			return true;
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_brand_taxonomy' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) );
		add_action( 'save_post_product', array( $this, 'save_meta' ), 10, 2 );

		add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'render_children' ) );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'cart_item_data' ), 10, 3 );
		add_filter( 'woocommerce_before_calculate_totals', array( $this, 'apply_cart_discount' ) );
		add_filter( 'woocommerce_related_products_args', array( $this, 'related_products_args' ) );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_brand_archive' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_activate(): void {
		// Meta-driven; no schema. Defaults seeded once.
		if ( false === get_option( self::OPTION_DISCOUNT, false ) ) {
			add_option( self::OPTION_DISCOUNT, 0 );
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_deactivate(): void {
		// Bundle meta + brand terms are content - never deleted.
	}

	/**
	 * Settings schema contribution.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function settings_schema(): array {
		return array(
			'bundle_discount_percent' => array(
				'type'    => 'number',
				'default' => 0,
				'label'   => __( 'درصد تخفیف باندل روی محصول اصلی', 'virgol-modules' ),
			),
		);
	}

	/**
	 * Bundle discount percent (option, filterable).
	 */
	public static function discount_percent(): float {
		$value = (float) get_option( self::OPTION_DISCOUNT, 0 );

		/**
		 * Filter the bundle discount percent.
		 *
		 * @param float $percent Percent (0-100 enforced).
		 */
		return (float) apply_filters( 'virgol/modules/bundle_discount_percent', $value );
	}

	/**
	 * Pure price helper: applies a clamped percent discount.
	 *
	 * @param float $price   Base price.
	 * @param float $percent Discount percent (clamped to 0-100).
	 */
	public static function discounted_price( float $price, float $percent ): float {
		$percent = max( 0.0, min( 100.0, $percent ) );

		return round( $price * ( 100.0 - $percent ) / 100.0, 2 );
	}

	// -------------------------------------------------------------------------
	// Bundle meta.
	// -------------------------------------------------------------------------

	/**
	 * Normalized bundle items for a product.
	 *
	 * @param int $product_id Product id.
	 * @return array<int, int> child product id => qty (>0).
	 */
	public static function items_for( int $product_id ): array {
		$raw   = get_post_meta( $product_id, self::META_ITEMS, true );
		$items = array();

		foreach ( (array) $raw as $child_id => $qty ) {
			$child_id = absint( $child_id );
			$qty      = (int) $qty;

			if ( $child_id > 0 && $child_id !== $product_id && $qty > 0 ) {
				$items[ $child_id ] = $qty;
			}
		}

		return $items;
	}

	/**
	 * Registers the bundle metabox on the product edit screen.
	 */
	public function add_metabox(): void {
		add_meta_box(
			'virgol-bundle-items',
			__( 'باندل هوشمند (محصولات همراه)', 'virgol-modules' ),
			array( $this, 'render_metabox' ),
			'product',
			'normal',
			'default'
		);
	}

	/**
	 * Renders the bundle items metabox (one `product_id:qty` per line).
	 *
	 * @param object $post Post.
	 */
	public function render_metabox( object $post ): void {
		$id    = (int) ( $post->ID ?? 0 );
		$items = self::items_for( $id );
		$lines = array();

		foreach ( $items as $child_id => $qty ) {
			$lines[] = $child_id . ':' . $qty;
		}

		wp_nonce_field( 'virgol_bundle_save', 'virgol_bundle_nonce' );
		?>
		<div class="virgol-bundle-metabox">
			<p class="description"><?php esc_html_e( 'در هر خط یک محصول همراه به شکل «شناسه:تعداد» بنویسید؛ این محصولات در صفحه محصول نمایش داده می‌شوند و تخفیف باندل روی همین محصول اصلی اعمال می‌شود.', 'virgol-modules' ); ?></p>
			<textarea name="virgol_bundle_items" rows="6" class="large-text" dir="ltr"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea>
			<p class="description"><?php esc_html_e( 'نمونه: 1024:2 (شناسه محصول ۱۰۲۴ با تعداد ۲)', 'virgol-modules' ); ?></p>
		</div>
		<?php
	}

	/**
	 * save_post_product handler: persists `_virgol_bundle_items`
	 * (nonce + capability checked; missing field never wipes meta).
	 *
	 * @param int    $post_id Product id.
	 * @param object $post    Post.
	 */
	public function save_meta( int $post_id, object $post = null ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$post_type = $post ? (string) ( $post->post_type ?? '' ) : (string) get_post_type( $post_id );

		if ( 'product' !== $post_type ) {
			return;
		}

		if ( ! isset( $_POST['virgol_bundle_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( (string) $_POST['virgol_bundle_nonce'] ), 'virgol_bundle_save' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked here.
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( ! isset( $_POST['virgol_bundle_items'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}

		$items = self::parse_items_text( (string) wp_unslash( (string) $_POST['virgol_bundle_items'] ), $post_id ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		update_post_meta( $post_id, self::META_ITEMS, $items );

		/**
		 * Fires after bundle meta is saved.
		 *
		 * @param int               $post_id Product id.
		 * @param array<int, int>   $items   Normalized items.
		 */
		do_action( 'virgol/modules/bundle_saved', $post_id, $items );
	}

	/**
	 * Parses "id:qty" lines into a sanitized items map.
	 *
	 * @param string $text       Raw textarea content.
	 * @param int    $product_id Product id (self excluded).
	 * @return array<int, int>
	 */
	public static function parse_items_text( string $text, int $product_id ): array {
		$items = array();

		foreach ( preg_split( '/\r\n|\r|\n/', $text ) ?: array() as $line ) {
			$line = trim( (string) $line );

			if ( '' === $line || ! preg_match( '/^(\d+)\s*:\s*(\d+)$/', $line, $m ) ) {
				continue;
			}

			$child_id = absint( $m[1] );
			$qty      = absint( $m[2] );

			if ( $child_id > 0 && $child_id !== $product_id && $qty > 0 ) {
				$items[ $child_id ] = $qty;
			}
		}

		return $items;
	}

	// -------------------------------------------------------------------------
	// Frontend: bundle contents display.
	// -------------------------------------------------------------------------

	/**
	 * Hook entry: renders the bundle children list under add-to-cart.
	 */
	public function render_children(): void {
		global $product;

		$id = is_object( $product ) && method_exists( $product, 'get_id' )
			? (int) $product->get_id()
			: (int) get_the_ID();

		if ( $id > 0 ) {
			$this->render_children_list( $id );
		}
	}

	/**
	 * Renders the bundle contents (children + quantities).
	 *
	 * @param int $product_id Main product id.
	 */
	public function render_children_list( int $product_id ): void {
		$items = self::items_for( $product_id );

		if ( empty( $items ) ) {
			return;
		}

		echo '<div class="vgl-bundle-items" data-virgol-bundle="' . esc_attr( (string) $product_id ) . '">';
		echo '<strong>' . esc_html__( 'محتویات باندل', 'virgol-modules' ) . '</strong>';
		echo '<ul>';

		foreach ( $items as $child_id => $qty ) {
			$child = function_exists( 'wc_get_product' ) ? wc_get_product( $child_id ) : null;
			$name  = is_object( $child ) && method_exists( $child, 'get_name' ) ? (string) $child->get_name() : '';
			$qty_fa = function_exists( 'virgol_fa_number' ) ? virgol_fa_number( (string) $qty ) : (string) $qty;

			echo '<li data-virgol-bundle-child="' . esc_attr( (string) $child_id ) . '" data-qty="' . esc_attr( (string) $qty ) . '">';

			if ( '' !== $name ) {
				echo esc_html( $name ) . ' ';
			}

			echo '<span class="vgl-bundle-qty">× ' . esc_html( $qty_fa ) . '</span>';
			echo '</li>';
		}

		echo '</ul>';

		$percent = self::discount_percent();

		if ( $percent > 0 ) {
			/* translators: %s: discount percent (Persian digits). */
			echo '<span class="vgl-bundle-discount-note">' . esc_html( sprintf( __( 'با خرید این باندل، %s٪ تخفیف روی قیمت اصلی اعمال می‌شود.', 'virgol-modules' ), function_exists( 'virgol_fa_number' ) ? virgol_fa_number( (string) $percent ) : (string) $percent ) ) . '</span>';
		}

		echo '</div>';
	}

	// -------------------------------------------------------------------------
	// Cart: deterministic display + discount model.
	// -------------------------------------------------------------------------

	/**
	 * Tags the cart item when the MAIN product has bundle items and a
	 * discount is configured; captures the base price ONCE (immutable).
	 *
	 * @param array<string, mixed> $cart_item_data Cart item data.
	 * @param int                  $product_id     Product id.
	 * @param int                  $variation_id   Variation id.
	 * @return array<string, mixed>
	 */
	public function cart_item_data( array $cart_item_data, int $product_id, int $variation_id = 0 ): array {
		if ( empty( self::items_for( $product_id ) ) || self::discount_percent() <= 0.0 ) {
			return $cart_item_data;
		}

		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
		$base    = is_object( $product ) && method_exists( $product, 'get_price' ) ? (float) $product->get_price() : 0.0;

		if ( $base <= 0.0 ) {
			return $cart_item_data;
		}

		$cart_item_data[ self::CART_FLAG_MAIN ] = 1;
		$cart_item_data[ self::CART_KEY_BASE ]  = $base;

		return $cart_item_data;
	}

	/**
	 * before_calculate_totals: applies the bundle discount to the main
	 * product only, recomputed from the immutable base price each pass -
	 * idempotent, never compounds, never double-adds children.
	 *
	 * @param object $cart WC_Cart.
	 */
	public function apply_cart_discount( object $cart ): void {
		$percent = self::discount_percent();

		if ( $percent <= 0.0 || ! method_exists( $cart, 'get_cart' ) ) {
			return;
		}

		foreach ( (array) $cart->get_cart() as $item ) {
			if ( ! is_array( $item ) || empty( $item[ self::CART_FLAG_MAIN ] ) ) {
				continue;
			}

			$data = $item['data'] ?? null;

			if ( ! is_object( $data ) || ! method_exists( $data, 'set_price' ) ) {
				continue;
			}

			$base = (float) ( $item[ self::CART_KEY_BASE ] ?? 0 );

			if ( $base <= 0.0 && method_exists( $data, 'get_price' ) ) {
				$base = (float) $data->get_price();
			}

			if ( $base <= 0.0 ) {
				continue;
			}

			$data->set_price( self::discounted_price( $base, $percent ) );
		}
	}

	// -------------------------------------------------------------------------
	// Related products boost.
	// -------------------------------------------------------------------------

	/**
	 * Includes bundle children in related products (cross-sell boost).
	 *
	 * @param array<string, mixed> $args Related products query args.
	 * @return array<string, mixed>
	 */
	public function related_products_args( array $args ): array {
		global $product;

		$id = is_object( $product ) && method_exists( $product, 'get_id' )
			? (int) $product->get_id()
			: (int) get_the_ID();

		if ( $id < 1 ) {
			return $args;
		}

		$children = array_keys( self::items_for( $id ) );

		if ( empty( $children ) ) {
			return $args;
		}

		$args['post__in'] = array_values( array_unique( array_merge( (array) ( $args['post__in'] ?? array() ), $children ) ) );

		return $args;
	}

	// -------------------------------------------------------------------------
	// Brand taxonomy (registered ONLY if absent repo-wide).
	// -------------------------------------------------------------------------

	/**
	 * Registers `virgol_brand` when no other package has registered it.
	 */
	public function register_brand_taxonomy(): void {
		if ( ! function_exists( 'register_taxonomy' ) ) {
			return;
		}

		if ( function_exists( 'taxonomy_exists' ) && taxonomy_exists( self::TAX_BRAND ) ) {
			return;
		}

		register_taxonomy(
			self::TAX_BRAND,
			array( 'product' ),
			array(
				'labels'            => array(
					'name'          => __( 'برندها', 'virgol-modules' ),
					'singular_name' => __( 'برند', 'virgol-modules' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => 'brand',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Adds the brand_id query var.
	 *
	 * @param array<int, string> $vars Query vars.
	 * @return array<int, string>
	 */
	public function query_vars( array $vars ): array {
		$vars[] = 'brand_id';

		return $vars;
	}

	/**
	 * Minimal brand landing: filters the main query by brand term id.
	 *
	 * @param object $query WP_Query.
	 */
	public function filter_brand_archive( object $query ): void {
		if ( ! method_exists( $query, 'get' ) || ! method_exists( $query, 'set' ) ) {
			return;
		}

		if ( is_admin() || ( method_exists( $query, 'is_main_query' ) && ! $query->is_main_query() ) ) {
			return;
		}

		$brand_id = absint( (string) ( $query->get( 'brand_id' ) ?? '' ) );

		if ( $brand_id < 1 ) {
			return;
		}

		$query->set(
			'tax_query',
			array(
				array(
					'taxonomy' => self::TAX_BRAND,
					'field'    => 'term_id',
					'terms'    => $brand_id,
				),
			)
		);
	}
}
