<?php
/**
 * Footer Builder renderer.
 *
 * Renders a persisted footer layout: columns with real content sources (menus,
 * contact settings, social URLs, newsletter integration point), optional trust
 * badges and copyright, scoped styling, and a guaranteed built-in fallback when
 * no layout applies.
 *
 * Columns without data render nothing: no placeholder headings, no invented
 * phone numbers or links.
 *
 * @package VIRGOL
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Render;

use VIRGOL\Core\Chrome\FooterLayouts;

defined( 'ABSPATH' ) || exit;

/**
 * Renders footer layouts.
 */
final class FooterRenderer {

	/**
	 * Renders a layout.
	 *
	 * @param array<string, mixed> $layout Layout.
	 */
	public static function render( array $layout ): void {
		$id      = (string) ( $layout['id'] ?? 'footer' );
		$columns = (array) ( $layout['columns'] ?? array() );
		$style   = (array) ( $layout['style'] ?? array() );

		// Render the columns first: a column with no data renders nothing, and the
		// grid must count only the columns that actually exist.
		$rendered = array();
		foreach ( $columns as $column ) {
			$html = self::column( (array) $column );

			if ( '' !== $html ) {
				$rendered[] = $html;
			}
		}

		$count = max( 1, min( 6, count( $rendered ) ) );

		$rules = array( '--vgl-footer-cols:' . $count );

		if ( ! empty( $style['bg'] ) ) {
			$rules[] = '--vgl-footer-bg:' . $style['bg'];
		}

		if ( ! empty( $style['text'] ) ) {
			$rules[] = '--vgl-footer-color:' . $style['text'];
		}

		if ( isset( $style['padding'] ) ) {
			$rules[] = '--vgl-footer-padding:' . (int) $style['padding'] . 'px';
		}

		if ( ! empty( $style['border_color'] ) ) {
			$rules[] = '--vgl-footer-border:' . $style['border_color'];
		}
		?>
		<footer class="vgl-footer vgl-footer--hb" data-footer="<?php echo esc_attr( $id ); ?>">
			<style>.vgl-footer--hb[data-footer="<?php echo esc_attr( $id ); ?>"]{<?php echo esc_html( implode( ';', $rules ) ); ?>}</style>

			<?php
			if ( ! empty( $layout['services'] ) ) {
				Chrome::footer_services();
			}
			?>

			<div class="vgl-footer__main">
				<div class="vgl-container vgl-footer__grid vgl-footer__grid--<?php echo (int) $count; ?>">
					<?php
					foreach ( $rendered as $column_html ) {
						echo $column_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per branch.
					}
					?>
				</div>
			</div>

			<?php
			if ( ! empty( $layout['payments'] ) ) {
				Chrome::footer_payments();
			}

			if ( ! empty( $layout['copyright'] ) ) {
				self::copyright();
			}
			?>
		</footer>
		<?php
	}

	/**
	 * Renders one column.
	 *
	 * @param array<string, mixed> $column Column configuration.
	 */
	private static function column( array $column ): string {
		$type = (string) ( $column['type'] ?? '' );
		$html = '';

		switch ( $type ) {
			case 'about':
				$html = self::about();
				break;

			case 'menu':
				$html = self::menu( (string) ( $column['menu'] ?? '' ) );
				break;

			case 'contact':
				$html = self::contact();
				break;

			case 'social':
				$html = self::social();
				break;

			case 'newsletter':
				$html = self::newsletter();
				break;

			case 'text':
				$html = '' !== trim( (string) ( $column['text'] ?? '' ) )
					? '<div class="vgl-footer__text">' . wp_kses_post( (string) $column['text'] ) . '</div>'
					: '';
				break;

			case 'links':
				$html = self::quick_links();
				break;
		}

		if ( '' === trim( $html ) ) {
			return ''; // No data, no column: never a placeholder heading.
		}

		$out = '<div class="vgl-footer__col vgl-footer__col--' . esc_attr( sanitize_html_class( $type ) ) . '">';

		$title = (string) ( $column['title'] ?? '' );
		if ( '' !== $title && ! in_array( $type, array( 'about', 'newsletter' ), true ) ) {
			$out .= '<h4>' . esc_html( $title ) . '</h4>';
		}

		return $out . $html . '</div>';
	}

	/**
	 * About column: logo, description, contact summary.
	 */
	private static function about(): string {
		ob_start();
		Chrome::logo();
		$logo = (string) ob_get_clean();

		$description = (string) self::setting( 'footer.description' );

		if ( '' !== $description ) {
			$logo .= '<p>' . esc_html( $description ) . '</p>';
		}

		return $logo . self::contact();
	}

	/**
	 * A WordPress menu by theme location or menu slug.
	 *
	 * @param string $menu Location or menu slug.
	 */
	private static function menu( string $menu ): string {
		if ( '' === $menu ) {
			$locations = get_nav_menu_locations();

			foreach ( array( 'virgol-footer', 'footer', 'virgol-primary' ) as $candidate ) {
				if ( ! empty( $locations[ $candidate ] ) ) {
					$menu = $candidate;
					break;
				}
			}
		}

		if ( '' === $menu ) {
			return '';
		}

		if ( ! has_nav_menu( $menu ) && ! wp_get_nav_menu_object( $menu ) ) {
			return '';
		}

		ob_start();
		wp_nav_menu(
			array(
				'theme_location' => has_nav_menu( $menu ) ? $menu : '',
				'menu'           => has_nav_menu( $menu ) ? '' : $menu,
				'container'      => false,
				'menu_class'     => 'vgl-footer__menu',
				'depth'          => 2,
				'fallback_cb'    => false,
			)
		);

		return (string) ob_get_clean();
	}

	/**
	 * Contact lines, only those actually configured.
	 */
	private static function contact(): string {
		$rows = array();

		$address = (string) self::setting( 'footer.address' );
		$phone   = (string) self::setting( 'footer.phone' );
		$email   = (string) self::setting( 'footer.email' );

		if ( '' !== $address ) {
			$rows[] = '<li class="vgl-footer__address">' . esc_html( $address ) . '</li>';
		}

		if ( '' !== $phone ) {
			$rows[] = '<li><a dir="ltr" href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></li>';
		}

		if ( '' !== $email ) {
			$rows[] = '<li><a dir="ltr" href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a></li>';
		}

		if ( ! $rows ) {
			return '';
		}

		return '<ul class="vgl-footer__contact">' . implode( '', $rows ) . '</ul>';
	}

	/**
	 * Social links, only those configured.
	 */
	private static function social(): string {
		$networks = array(
			'instagram' => 'اینستاگرام',
			'telegram'  => 'تلگرام',
			'whatsapp'  => 'واتس‌اپ',
			'linkedin'  => 'لینکدین',
			'x'         => 'ایکس',
		);

		$links = array();
		foreach ( $networks as $key => $label ) {
			$url = (string) self::setting( 'footer.' . $key );

			if ( '' === $url ) {
				continue;
			}

			$links[] = sprintf(
				'<a class="vgl-footer__social-link vgl-footer__social-link--%s" href="%s" rel="noopener nofollow" target="_blank">%s</a>',
				esc_attr( $key ),
				esc_url( $url ),
				esc_html( $label )
			);
		}

		if ( ! $links ) {
			return '';
		}

		return '<div class="vgl-footer__social">' . implode( '', $links ) . '</div>';
	}

	/**
	 * Newsletter form with a real integration point.
	 *
	 * The form posts to `admin-post` and fires `virgol/footer/newsletter_signup`,
	 * so a mailing integration can subscribe the address without this theme
	 * pretending to have a mail service of its own.
	 */
	private static function newsletter(): string {
		$note = (string) self::setting( 'footer.newsletter_note' );

		$out  = '<form class="vgl-footer__newsletter" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$out .= '<input type="hidden" name="action" value="virgol_footer_newsletter" />';
		$out .= wp_nonce_field( 'virgol_footer_newsletter', '_wpnonce', true, false );
		$out .= '<label class="screen-reader-text" for="vgl-newsletter-email">' . esc_html__( 'ایمیل', 'virgol-child' ) . '</label>';
		$out .= '<input id="vgl-newsletter-email" type="email" name="email" required placeholder="' . esc_attr__( 'ایمیل شما', 'virgol-child' ) . '" />';
		$out .= '<button type="submit">' . esc_html__( 'عضویت', 'virgol-child' ) . '</button>';
		$out .= '</form>';

		if ( '' !== $note ) {
			$out .= '<p class="vgl-footer__hint">' . esc_html( $note ) . '</p>';
		}

		if ( isset( $_GET['virgol_newsletter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- status flag only.
			$out .= '<p class="vgl-footer__hint">' . esc_html__( 'ثبت شد. سپاس از همراهی شما.', 'virgol-child' ) . '</p>';
		}

		return $out;
	}

	/**
	 * Quick links (real storefront destinations).
	 */
	private static function quick_links(): string {
		$links = array(
			array( home_url( '/shop/' ), __( 'همه محصولات', 'virgol-child' ) ),
			array( home_url( '/shop/?on_sale=1' ), __( 'تخفیف‌ها', 'virgol-child' ) ),
			array( home_url( '/my-account/' ), __( 'حساب کاربری', 'virgol-child' ) ),
			array( home_url( '/cart/' ), __( 'سبد خرید', 'virgol-child' ) ),
			array( home_url( '/about/' ), __( 'درباره ما', 'virgol-child' ) ),
			array( home_url( '/contact/' ), __( 'تماس با ما', 'virgol-child' ) ),
		);

		$out = '<ul class="vgl-footer__links">';
		foreach ( $links as $link ) {
			$out .= '<li><a href="' . esc_url( (string) $link[0] ) . '">' . esc_html( (string) $link[1] ) . '</a></li>';
		}

		return $out . '</ul>';
	}

	/**
	 * Copyright row.
	 */
	private static function copyright(): void {
		$custom = (string) self::setting( 'footer.copyright' );

		if ( '' !== $custom ) {
			echo '<div class="vgl-footer__copyright"><div class="vgl-container">';
			echo wp_kses_post( str_replace( '{year}', esc_html( (string) gmdate( 'Y' ) ), $custom ) );
			echo '</div></div>';

			return;
		}

		Chrome::footer_copyright();
	}

	/**
	 * Reads a footer setting, tolerating a missing Core.
	 *
	 * @param string $id Settings id.
	 */
	private static function setting( string $id ): string {
		$settings = function_exists( 'virgol_child' ) && null !== virgol_child() ? virgol_child()->core_settings() : null;

		if ( $settings && method_exists( $settings, 'get' ) ) {
			$value = $settings->get( $id );

			return is_scalar( $value ) ? (string) $value : '';
		}

		return '';
	}
}
