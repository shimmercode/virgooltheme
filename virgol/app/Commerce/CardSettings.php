<?php
/**
 * Product card element settings.
 *
 * The card renderer owns the markup; this class owns the *defaults* an
 * administrator chooses in the settings screen (which elements a card shows and
 * which layout variant it uses). Explicit widget/loop arguments always win, so a
 * per-instance Elementor choice is never overridden by a global default.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Card defaults.
 */
final class CardSettings {

	/**
	 * Element flags with their fallback values (used when Core is absent).
	 *
	 * @var array<string, bool>
	 */
	public const FLAGS = array(
		'show_image'       => true,
		'show_hover_image' => true,
		'show_title'       => true,
		'show_price'       => true,
		'show_discount'    => true,
		'show_badge'       => true,
		'show_rating'      => true,
		'show_stock'       => false,
		'show_swatches'    => true,
		'show_quick_view'  => true,
		'show_wishlist'    => true,
		'show_compare'     => false,
		'show_add_to_cart' => true,
	);

	/**
	 * Allowed layout variants.
	 *
	 * @var array<int, string>
	 */
	public const LAYOUTS = array( 'grid', 'list', 'overlay' );

	/**
	 * Current defaults, read from Core settings and filtered through the schema.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		$settings = function_exists( 'virgol' ) && null !== virgol()->settings() ? virgol()->settings() : null;
		$out      = array();

		foreach ( self::FLAGS as $flag => $fallback ) {
			$out[ $flag ] = $fallback;

			if ( null === $settings ) {
				continue;
			}

			$value = $settings->get( 'card.' . $flag );

			if ( null !== $value && is_scalar( $value ) ) {
				$out[ $flag ] = (bool) $value;
			}
		}

		$layout = null !== $settings ? $settings->get( 'card.layout' ) : null;
		$out['layout'] = in_array( $layout, self::LAYOUTS, true ) ? (string) $layout : 'grid';

		return $out;
	}
}
