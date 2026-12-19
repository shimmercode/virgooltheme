<?php
/**
 * Small, measured front-end optimisations.
 *
 * Each is controlled by a setting and only removes WordPress output that most
 * commercial themes remove; nothing here changes behaviour of content.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Setup;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Module;

/**
 * Performance and head hygiene.
 */
final class Optimizations extends Module {

	/**
	 * Register hooks.
	 */
	public function register(): void {
		$options = $this->container->get( 'options' );

		if ( $options->flag( 'disable_emoji' ) ) {
			remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
			remove_action( 'wp_print_styles', 'print_emoji_styles' );
			remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
			remove_action( 'admin_print_styles', 'print_emoji_styles' );
			add_filter( 'emoji_svg_url', '__return_false' );
		}

		remove_action( 'wp_head', 'wp_generator' );

		add_action( 'wp_head', array( $this, 'theme_color' ), 5 );
		add_filter( 'wp_resource_hints', array( $this, 'resource_hints' ), 10, 2 );
	}

	/**
	 * Emit a theme-color meta tag matching the configured brand colour.
	 */
	public function theme_color(): void {
		$color = (string) $this->container->get( 'options' )->get( 'color_primary' );

		if ( $color ) {
			printf( '<meta name="theme-color" content="%s">' . "\n", esc_attr( $color ) );
		}
	}

	/**
	 * Drop the default s.w.org dns-prefetch (unused by this theme).
	 *
	 * @param array<int, mixed>  $urls          Hint URLs.
	 * @param string             $relation_type Relation type.
	 *
	 * @return array<int, mixed>
	 */
	public function resource_hints( array $urls, string $relation_type ): array {
		if ( 'dns-prefetch' !== $relation_type ) {
			return $urls;
		}

		return array_values(
			array_filter(
				$urls,
				static function ( $url ) {
					$value = is_array( $url ) ? ( $url['href'] ?? '' ) : $url;

					return false === strpos( (string) $value, 's.w.org' );
				}
			)
		);
	}
}
