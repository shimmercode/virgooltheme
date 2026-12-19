<?php
/**
 * Header Builder renderer.
 *
 * Renders a persisted header layout (component order, alignment, styling,
 * visibility, sticky/transparent) by reusing the exact component implementations
 * used by the built-in header, so the two can never diverge. When no layout
 * applies, the theme falls back to the built-in header (`Chrome::header()`).
 *
 * Every visual value the layout carries is emitted as a scoped CSS custom
 * property, so the design tokens keep working underneath: a layout sets
 * `--vgl-hb-bg` etc., and the component CSS consumes them.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Render;

use VIRGOL\Core\Chrome\HeaderLayouts;

defined( 'ABSPATH' ) || exit;

/**
 * Renders header layouts.
 */
final class HeaderRenderer {

	/**
	 * Renders a layout.
	 *
	 * @param array<string, mixed> $layout Sanitised layout.
	 */
	public static function render( array $layout ): void {
		$id      = (string) ( $layout['id'] ?? 'layout' );
		$classes = array( 'virgol-chrome', 'virgol-hb' );

		if ( ! empty( $layout['sticky'] ) ) {
			$classes[] = 'virgol-chrome--sticky';
		}

		if ( ! empty( $layout['transparent'] ) ) {
			$classes[] = 'vgl-hb--transparent';
		}

		$visibility = (array) ( $layout['visibility'] ?? array() );
		foreach ( array( 'tablet', 'mobile' ) as $device ) {
			if ( empty( $visibility[ $device ] ) ) {
				$classes[] = 'vgl-hb--hide-' . $device;
			}
		}

		$classes[] = 'vgl-hb--mobile-' . ( 'inline' === ( $layout['mobile'] ?? 'drawer' ) ? 'inline' : 'drawer' );

		$vars = self::style_vars( $layout );
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-header="<?php echo esc_attr( $id ); ?>">
			<?php if ( '' !== $vars ) : ?>
				<style><?php echo $vars; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated from validated values. ?></style>
			<?php endif; ?>

			<?php Chrome::announcement_bar(); ?>

			<?php
			foreach ( HeaderLayouts::ROWS as $row_key => $row_label ) {
				$row = (array) ( $layout['rows'][ $row_key ] ?? array() );

				if ( empty( $row['components'] ) ) {
					continue;
				}

				self::row( $row_key, $row, $layout );
			}
			?>

			<?php
			if ( 'drawer' === ( $layout['mobile'] ?? 'drawer' ) ) {
				Chrome::mobile_drawer();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Renders one row.
	 *
	 * @param string               $row_key Row id (top/main/bottom).
	 * @param array<string, mixed> $row     Row configuration.
	 * @param array<string, mixed> $layout  Full layout.
	 */
	private static function row( string $row_key, array $row, array $layout ): void {
		$align = (string) ( $row['align'] ?? 'between' );
		$class = 'vgl-hb__row vgl-hb__row--' . sanitize_html_class( $row_key ) . ' vgl-hb__align--' . sanitize_html_class( $align );
		?>
		<div class="<?php echo esc_attr( $class ); ?>" data-row="<?php echo esc_attr( $row_key ); ?>">
			<div class="vgl-container vgl-hb__inner">
				<?php
				foreach ( (array) $row['components'] as $component ) {
					self::component( (string) $component, $layout );
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders a single component.
	 *
	 * @param string               $component Component id.
	 * @param array<string, mixed> $layout    Full layout.
	 */
	private static function component( string $component, array $layout ): void {
		echo '<div class="vgl-hb__item vgl-hb__item--' . esc_attr( sanitize_html_class( $component ) ) . '">';

		switch ( $component ) {
			case 'logo':
				Chrome::component_logo();
				break;

			case 'nav':
				Chrome::header_nav();
				break;

			case 'search':
				Chrome::component_search();
				break;

			case 'account':
				Chrome::component_account();
				break;

			case 'wishlist':
				Chrome::component_wishlist();
				break;

			case 'cart':
				Chrome::component_cart();
				break;

			case 'burger':
				Chrome::component_burger();
				break;

			case 'announcement':
				Chrome::announcement_bar();
				break;
		}

		echo '</div>';
	}

	/**
	 * Scoped custom properties for the layout's style block.
	 *
	 * @param array<string, mixed> $layout Layout.
	 */
	private static function style_vars( array $layout ): string {
		$style = (array) ( $layout['style'] ?? array() );
		$id    = (string) ( $layout['id'] ?? 'layout' );
		$rules = array();

		if ( ! empty( $style['bg'] ) ) {
			$rules[] = '--vgl-hb-bg:' . $style['bg'];
		}

		if ( ! empty( $style['text'] ) ) {
			$rules[] = '--vgl-hb-color:' . $style['text'];
		}

		if ( ! empty( $style['height'] ) ) {
			$rules[] = '--vgl-hb-height:' . (int) $style['height'] . 'px';
		}

		if ( isset( $style['border_width'] ) ) {
			$rules[] = '--vgl-hb-border-width:' . (int) $style['border_width'] . 'px';
		}

		if ( ! empty( $style['border_color'] ) ) {
			$rules[] = '--vgl-hb-border-color:' . $style['border_color'];
		}

		if ( isset( $style['radius'] ) ) {
			$rules[] = '--vgl-hb-radius:' . (int) $style['radius'] . 'px';
		}

		$shadows = array(
			'none' => 'none',
			'sm'   => 'var(--vgl-shadow-sm)',
			'md'   => 'var(--vgl-shadow-md)',
		);
		$shadow  = (string) ( $style['shadow'] ?? 'none' );
		$rules[] = '--vgl-hb-shadow:' . ( $shadows[ $shadow ] ?? 'none' );

		if ( ! $rules ) {
			return '';
		}

		return '.vgl-hb[data-header="' . esc_attr( $id ) . '"]{' . implode( ';', $rules ) . '}';
	}
}
