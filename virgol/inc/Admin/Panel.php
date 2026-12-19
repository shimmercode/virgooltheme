<?php
/**
 * Admin control centre.
 *
 * One screen, tabs generated from the settings schema. Controls are rendered
 * from the same metadata that drives sanitisation and the design tokens, so a
 * control cannot exist without a real effect.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Admin;

defined( 'ABSPATH' ) || exit;

use Virgol\Core\Compat;
use Virgol\Core\Module;
use Virgol\Options\Options;
use Virgol\Options\Schema;

/**
 * Theme settings screen.
 */
final class Panel extends Module {

	private const CAPABILITY = 'manage_options';
	private const SLUG       = 'virgol';
	private const GROUP      = 'virgol_settings_group';

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
		add_action( 'admin_post_virgol_reset_options', array( $this, 'handle_reset' ) );
	}

	/**
	 * Add the theme screen.
	 */
	public function menu(): void {
		add_theme_page(
			__( 'VIRGOL settings', 'virgol' ),
			__( 'VIRGOL', 'virgol' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-store',
			59
		);
	}

	/**
	 * Register the option with the Settings API.
	 */
	public function settings(): void {
		register_setting(
			self::GROUP,
			Options::KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitise the submitted settings.
	 *
	 * @param mixed $input Raw value from options.php.
	 *
	 * @return array<string, mixed>
	 */
	public function sanitize( $input ): array {
		$options = $this->container->get( 'options' );

		if ( ! $options instanceof Options ) {
			return array();
		}

		return $options->sanitize( is_array( $input ) ? $input : array() );
	}

	/**
	 * Delete stored settings so the schema defaults apply again.
	 */
	public function handle_reset(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'virgol' ), 403 );
		}

		check_admin_referer( 'virgol_reset_options' );

		delete_option( Options::KEY );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::SLUG,
					'reset'   => '1',
				),
				admin_url( 'themes.php' )
			)
		);
		exit;
	}

	/**
	 * Current tab key, validated against the schema.
	 */
	private function current_tab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab switch.
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'design';
		$tabs = array_keys( Schema::tab_labels() );

		if ( 'system' === $tab ) {
			return $tab;
		}

		return in_array( $tab, $tabs, true ) ? $tab : 'design';
	}

	/**
	 * Render the screen.
	 */
	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$options  = $this->container->get( 'options' );
		$tab      = $this->current_tab();
		$labels   = Schema::tab_labels();
		$by_tab   = Schema::by_tab();
		$current  = $options->all();

		echo '<div class="wrap vg-admin">';
		echo '<h1 class="vg-admin__title">' . esc_html__( 'VIRGOL control centre', 'virgol' ) . '</h1>';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( isset( $_GET['reset'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>'
				. esc_html__( 'Settings were reset to their defaults.', 'virgol' )
				. '</p></div>';
		}

		settings_errors();

		$base = add_query_arg( array( 'page' => self::SLUG ), admin_url( 'themes.php' ) );

		echo '<nav class="vg-admin__tabs">';

		foreach ( $labels as $key => $label ) {
			printf(
				'<a class="vg-admin__tab%1$s" href="%2$s">%3$s</a>',
				$key === $tab ? ' is-active' : '',
				esc_url( add_query_arg( array( 'tab' => $key ), $base ) ),
				esc_html( $label )
			);
		}

		printf(
			'<a class="vg-admin__tab%1$s" href="%2$s">%3$s</a>',
			'system' === $tab ? ' is-active' : '',
			esc_url( add_query_arg( array( 'tab' => 'system' ), $base ) ),
			esc_html__( 'System status', 'virgol' )
		);

		echo '</nav>';

		if ( 'system' === $tab ) {
			$this->render_status();

			echo '</div>';

			return;
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '" class="vg-admin__form">';

		settings_fields( self::GROUP );

		echo '<div class="vg-admin__grid">';

		foreach ( ( $by_tab[ $tab ] ?? array() ) as $key => $field ) {
			$this->render_field( $key, $field, $current[ $key ] ?? $field['default'] );
		}

		echo '</div>';

		submit_button( __( 'Save changes', 'virgol' ) );

		echo '</form>';

		echo '<div class="vg-admin__footer">';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'virgol_reset_options' );
		echo '<input type="hidden" name="action" value="virgol_reset_options">';
		submit_button( __( 'Reset all settings to defaults', 'virgol' ), 'secondary', 'submit', false );
		echo '</form>';
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render one control.
	 *
	 * @param string               $key   Setting key.
	 * @param array<string, mixed> $field Schema definition.
	 * @param mixed                $value Current value.
	 */
	private function render_field( string $key, array $field, $value ): void {
		$name = sprintf( '%s[%s]', Options::KEY, $key );
		$id   = 'vg-field-' . $key;
		$type = $field['type'] ?? 'text';

		echo '<div class="vg-admin__field">';
		echo '<label class="vg-admin__label" for="' . esc_attr( $id ) . '">' . esc_html( (string) $field['label'] ) . '</label>';

		switch ( $type ) {
			case 'color':
				printf(
					'<span class="vg-admin__color"><input type="color" id="%1$s" name="%2$s" value="%3$s">'
					. '<code>%3$s</code></span>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;

			case 'number':
				printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="%6$s" class="small-text">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					esc_attr( (string) ( $field['min'] ?? 0 ) ),
					esc_attr( (string) ( $field['max'] ?? 999 ) ),
					esc_attr( (string) ( $field['step'] ?? 1 ) )
				);
				break;

			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';

				foreach ( (array) ( $field['choices'] ?? array() ) as $choice_value => $label ) {
					printf(
						'<option value="%1$s"%2$s>%3$s</option>',
						esc_attr( (string) $choice_value ),
						selected( (string) $value, (string) $choice_value, false ),
						esc_html( (string) $label )
					);
				}

				echo '</select>';
				break;

			case 'checkbox':
				printf(
					'<label class="vg-admin__switch"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s>'
					. '<span>%4$s</span></label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( (bool) $value, true, false ),
					esc_html__( 'Enabled', 'virgol' )
				);
				break;

			case 'css':
				printf(
					'<textarea id="%1$s" name="%2$s" rows="8" class="large-text code" spellcheck="false">%3$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_textarea( (string) $value )
				);
				break;

			case 'text':
			default:
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;
		}

		echo '</div>';
	}

	/**
	 * Real system information — every value is read live from the environment.
	 */
	private function render_status(): void {
		$rows = array(
			__( 'Theme version', 'virgol' )      => VIRGOL_VERSION,
			__( 'WordPress version', 'virgol' )  => get_bloginfo( 'version' ),
			__( 'PHP version', 'virgol' )        => PHP_VERSION,
			__( 'WooCommerce', 'virgol' )        => Compat::has_woocommerce() ? ( defined( 'WC_VERSION' ) ? WC_VERSION : __( 'Active', 'virgol' ) ) : __( 'Not active', 'virgol' ),
			__( 'WooCommerce HPOS', 'virgol' )   => Compat::has_woocommerce() ? ( Compat::woo_hpos_enabled() ? __( 'Enabled', 'virgol' ) : __( 'Disabled', 'virgol' ) ) : '—',
			__( 'Elementor', 'virgol' )          => Compat::has_elementor() ? ( defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : __( 'Active', 'virgol' ) ) : __( 'Not active', 'virgol' ),
			__( 'Elementor Pro', 'virgol' )      => Compat::has_elementor_pro() ? __( 'Active (optional)', 'virgol' ) : __( 'Not active (optional)', 'virgol' ),
			__( 'Language / direction', 'virgol' ) => sprintf( '%s / %s', get_locale(), Compat::is_rtl() ? 'rtl' : 'ltr' ),
			__( 'Memory limit', 'virgol' )       => (string) WP_MEMORY_LIMIT,
			__( 'Debug mode', 'virgol' )         => ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? __( 'On', 'virgol' ) : __( 'Off', 'virgol' ),
			__( 'Theme directory', 'virgol' )    => VIRGOL_DIR,
		);

		echo '<table class="widefat striped vg-admin__status"><tbody>';

		foreach ( $rows as $label => $value ) {
			printf(
				'<tr><th scope="row">%s</th><td><code>%s</code></td></tr>',
				esc_html( (string) $label ),
				esc_html( (string) $value )
			);
		}

		echo '</tbody></table>';
	}
}
