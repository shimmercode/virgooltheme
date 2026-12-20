<?php
/**
 * VIRGOL Child - Product actions (favorites/compare integration).
 *
 * Wires the modules' heart buttons into the VIRGOL surfaces:
 *  - unified product card (via the `virgol/builder/product_card` filter),
 *  - single product page (after the add-to-cart form - a hook WoodMart
 *    actually fires in every product design).
 *
 * @package VIRGOL_Child\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Product actions service.
 */
final class ProductActions {

	/**
	 * Hooks.
	 */
	public function register(): void {
		add_filter( 'virgol/builder/product_card', array( __CLASS__, 'card_favorite' ), 10, 2 );
		add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'single_actions_row' ), 30 );

		/*
		 * The compare control only appears when a compare list really exists. The
		 * favorites module owns that storage (durable table + per-user index, capped at
		 * four products), so the card asks the module instead of shipping a button that
		 * does nothing.
		 */
		add_filter( 'virgol/card/compare_enabled', array( __CLASS__, 'compare_available' ), 10, 2 );

		/*
		 * Cards can be rendered on any page (shop, product, front page, Elementor
		 * template), so the quick-view runtime is loaded by the card that needs it rather
		 * than by a page-type guess: a button that does nothing is worse than a script
		 * that is only sometimes there.
		 */
		add_filter( 'virgol/builder/product_card', array( __CLASS__, 'enqueue_card_actions' ), 5, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_card_actions_early' ), 31 );
	}

	/**
	 * Enqueues the product-card runtime (quick view) as soon as a card is rendered.
	 *
	 * @param string $html    Card HTML.
	 * @param mixed  $product Product.
	 */
	public static function enqueue_card_actions( $html, $product = null ) {
		self::maybe_enqueue();

		return $html;
	}

	/**
	 * Enqueues the runtime up front on the pages that are certainly cards-heavy.
	 */
	public static function enqueue_card_actions_early(): void {
		if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
			self::maybe_enqueue();
		}
	}

	/**
	 * Registers once; normalised paths are avoided so a card rendered in the footer still
	 * prints the script (footer scripts are printed after the loop).
	 */
	private static function maybe_enqueue(): void {
		if ( ! class_exists( 'WooCommerce' ) || wp_script_is( 'virgol-card-actions', 'enqueued' ) ) {
			return;
		}

		$file = VIRGOL_CHILD_DIR . 'assets/js/virgol-card-actions.js';

		if ( ! is_file( $file ) ) {
			return;
		}

		wp_enqueue_script(
			'virgol-card-actions',
			VIRGOL_CHILD_URL . 'assets/js/virgol-card-actions.js',
			array( 'virgol-child-base' ),
			(string) filemtime( $file ),
			true
		);
	}

	/**
	 * Whether the favorites/compare module is active and can store a compare list.
	 *
	 * @param bool  $enabled Current value.
	 * @param mixed $product Product (unused).
	 */
	public static function compare_available( $enabled, $product = null ): bool {
		if ( true === $enabled && self::favorites_active() ) {
			return true;
		}

		return self::favorites_active();
	}

	/**
	 * Whether the favorites module (which owns both lists and their storage) is active.
	 *
	 * Buttons are only rendered when they can actually do something; the module is what
	 * persists a list, so without it a heart would be decoration.
	 */
	public static function favorites_active(): bool {
		if ( ! class_exists( 'VIRGOL\Modules\Modules\Favorites' ) ) {
			return false;
		}

		try {
			$modules = function_exists( 'virgol' ) && null !== virgol()->modules() ? virgol()->modules() : null;

			return null !== $modules && $modules->is_active( 'favorites' );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Injects the favorites heart onto the unified card (over the media).
	 *
	 * @param string               $html    Card HTML (escaped by the renderer).
	 * @param \WC_Product|object|null $product Product.
	 * @return string
	 */
	public static function card_favorite( string $html, $product = null ): string {
		if ( '' === $html || ! $product || ! method_exists( $product, 'get_id' ) || ! self::favorites_active() ) {
			return $html;
		}

		$guest = is_user_logged_in() ? '0' : '1';
		$login = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );

		$heart  = '<button type="button" class="vgl-fav-btn vgl-fav-btn--card" data-product-id="' . esc_attr( (string) $product->get_id() ) . '" data-list="favorite" data-guest="' . esc_attr( $guest ) . '" data-login-url="' . esc_url( $login ) . '" aria-label="' . esc_attr__( 'افزودن به علاقه‌مندی‌ها', 'virgol-modules' ) . '">';
		$heart .= '<span class="vgl-fav-btn__icon" aria-hidden="true">♥</span>';
		$heart .= '</button>';

		// The media anchor is the first `</a>` of the card markup.
		$pos = strpos( $html, '</a>' );

		if ( false === $pos ) {
			return $html;
		}

		return substr_replace( $html, $heart, $pos + 4, 0 );
	}

	/**
	 * Favorites/compare row on the single product page.
	 */
	public static function single_actions_row(): void {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;

		if ( ! $product || ! method_exists( $product, 'get_id' ) || ! self::favorites_active() ) {
			return;
		}

		$guest = is_user_logged_in() ? '0' : '1';
		$login = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
		?>
		<div class="vgl-single-actions">
			<button type="button" class="vgl-fav-btn vgl-fav-btn--single" data-product-id="<?php echo esc_attr( (string) $product->get_id() ); ?>" data-list="favorite" data-guest="<?php echo esc_attr( $guest ); ?>" data-login-url="<?php echo esc_url( $login ); ?>">
				<span class="vgl-fav-btn__icon" aria-hidden="true">♥</span>
				<span class="vgl-fav-btn__label"><?php esc_html_e( 'افزودن به علاقه‌مندی‌ها', 'virgol-modules' ); ?></span>
			</button>
			<button type="button" class="vgl-fav-btn vgl-fav-btn--single" data-product-id="<?php echo esc_attr( (string) $product->get_id() ); ?>" data-list="compare" data-guest="<?php echo esc_attr( $guest ); ?>" data-login-url="<?php echo esc_url( $login ); ?>">
				<span class="vgl-fav-btn__icon" aria-hidden="true">⇄</span>
				<span class="vgl-fav-btn__label"><?php esc_html_e( 'مقایسه', 'virgol-modules' ); ?></span>
			</button>
		</div>
		<?php
	}
}
