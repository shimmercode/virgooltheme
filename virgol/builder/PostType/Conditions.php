<?php
/**
 * VIRGOL Visual Builder - Template conditions (VGL-024).
 *
 * Decides WHERE a template renders: location (front/shop/product/page/
 * cart/checkout/account/product_cat), device (all/desktop/mobile) and
 * priority. Resolution picks the highest-priority matching template.
 *
 * @package VIRGOL\VisualBuilder\PostType
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Template conditions.
 */
final class Conditions {

	/**
	 * Location map: id => label (Persian, shown in the editor).
	 *
	 * @var array<string, string>
	 */
	public const LOCATIONS = array(
		'front'       => 'صفحه اصلی',
		'shop'        => 'آرشیو محصولات',
		'product'     => 'صفحه محصول',
		'product_cat' => 'دسته‌بندی محصولات',
		'page'        => 'برگه مشخص',
		'cart'        => 'سبد خرید',
		'checkout'    => 'تسویه‌حساب',
		'account'     => 'حساب کاربری',
		'global'      => 'همه‌جا (ساکت)',
	);

	/**
	 * Registers hooks (meta box for conditions on the CPT list screen).
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ) );
	}

	/**
	 * Registers REST-visible meta.
	 */
	public function register_meta(): void {
		register_post_meta(
			TemplateCPT::SLUG,
			TemplateCPT::META_TREE,
			array(
				'show_in_rest' => false,
				'single'       => true,
				'type'         => 'string',
				'auth_callback' => static fn (): bool => current_user_can( 'manage_options' ),
			)
		);

		register_post_meta(
			TemplateCPT::SLUG,
			TemplateCPT::META_CONDITIONS,
			array(
				'show_in_rest' => false,
				'single'       => true,
				'type'         => 'string',
				'auth_callback' => static fn (): bool => current_user_can( 'manage_options' ),
			)
		);
	}

	/**
	 * Sanitizes a conditions payload.
	 *
	 * Each condition: {location, page_id?, device, priority}.
	 *
	 * @param array<string, mixed>|null $conditions Raw list.
	 * @return array<int, array<string, mixed>>
	 */
	public function sanitize( ?array $conditions ): array {
		$out = array();

		foreach ( (array) $conditions as $condition ) {
			if ( ! is_array( $condition ) ) {
				continue;
			}

			$location = (string) ( $condition['location'] ?? '' );

			if ( ! isset( self::LOCATIONS[ $location ] ) ) {
				continue;
			}

			$device = (string) ( $condition['device'] ?? 'all' );

			if ( ! in_array( $device, array( 'all', 'desktop', 'mobile' ), true ) ) {
				$device = 'all';
			}

			$priority = max( 1, min( 100, (int) ( $condition['priority'] ?? 10 ) ) );
			$page_id  = max( 0, min( 999999, (int) ( $condition['page_id'] ?? 0 ) ) );

			if ( 'page' === $location && $page_id < 1 ) {
				continue;
			}

			$out[] = array(
				'location' => $location,
				'page_id'  => 'page' === $location ? $page_id : 0,
				'device'   => $device,
				'priority' => $priority,
			);
		}

		return $out;
	}

	/**
	 * Whether a conditions list matches the current request context.
	 *
	 * @param array<string, mixed>|null $conditions Conditions.
	 */
	public function matches_current( ?array $conditions ): bool {
		foreach ( $this->sanitize( $conditions ) as $condition ) {
			if ( $this->condition_matches( $condition ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether one condition matches the current request.
	 *
	 * @param array<string, mixed> $condition Condition.
	 */
	private function condition_matches( array $condition ): bool {
		// Device gate.
		$device = $condition['device'] ?? 'all';

		if ( 'mobile' === $device && ! wp_is_mobile() ) {
			return false;
		}

		if ( 'desktop' === $device && wp_is_mobile() ) {
			return false;
		}

		$location = (string) ( $condition['location'] ?? '' );

		switch ( $location ) {
			case 'front':
				return is_front_page();

			case 'shop':
				return function_exists( 'is_shop' ) ? is_shop() : false;

			case 'product':
				return function_exists( 'is_product' ) ? is_product() : false;

			case 'product_cat':
				return is_tax( 'product_cat' );

			case 'cart':
				return function_exists( 'is_cart' ) ? is_cart() : false;

			case 'checkout':
				return function_exists( 'is_checkout' ) ? is_checkout() : false;

			case 'account':
				return function_exists( 'is_account_page' ) ? is_account_page() : false;

			case 'page':
				$page_id = (int) ( $condition['page_id'] ?? 0 );

				return $page_id > 0 && is_page( $page_id );

			case 'global':
				return false; // 'global' only renders through explicit slots.
		}

		return false;
	}

	/**
	 * Resolves the template to render for the current request + slot.
	 *
	 * @param string|null $slot Optional slot filter (header|footer|content).
	 * @return array<string, mixed>|null Winning template document.
	 */
	public function resolve( ?string $slot = null ): ?array {
		static $cache = null;

		if ( null === $cache ) {
			$cache = array();
		}

		$cache_key = (string) $slot;

		if ( isset( $cache[ $cache_key ] ) ) {
			return $cache[ $cache_key ] ?? null;
		}

		$templates = get_posts(
			array(
				'post_type'      => TemplateCPT::SLUG,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);

		$best  = null;
		$best_priority = -1;
		$cpt   = new TemplateCPT();

		foreach ( $templates as $post ) {
			$doc        = $cpt->load( (int) $post->ID );
			$conditions = $doc['conditions'] ?? array();

			if ( ! $this->matches_current( $conditions ) ) {
				continue;
			}

			foreach ( $this->sanitize( $conditions ) as $condition ) {
				if ( ! $this->condition_matches( $condition ) ) {
					continue;
				}

				if ( null !== $slot ) {
					$condition_slot = (string) ( $condition['slot'] ?? '' );

					if ( '' !== $condition_slot && $condition_slot !== $slot ) {
						continue;
					}
				}

				$priority = (int) ( $condition['priority'] ?? 10 );

				if ( $priority > $best_priority ) {
					$best_priority = $priority;
					$best          = $doc;
				}
			}
		}

		$cache[ $cache_key ] = $best;

		/**
		 * Filter the resolved template.
		 *
		 * @param array<string, mixed>|null $best Winning template.
		 * @param string|null $slot Slot id.
		 */
		return apply_filters( 'virgol/builder/resolved_template', $best, $slot );
	}
}
