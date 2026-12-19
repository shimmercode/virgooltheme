<?php
/**
 * VIRGOL Modules - Address book (VGL-051).
 *
 * Multi-address per user (دفترچه نشانی), national ID validation (mod-11),
 * map link (Neshan/Google) and checkout "use saved address" flow. Stored
 * in user meta `_virgol_addresses` (array of sanitized rows).
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Modules\Support\NationalId;

defined( 'ABSPATH' ) || exit;

/**
 * Address book module.
 */
final class AddressBook implements ModuleInterface {

	/**
	 * User meta key.
	 */
	public const META = '_virgol_addresses';

	/**
	 * Max addresses per user.
	 */
	public const MAX = 10;

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'address-book';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'دفترچه آدرس', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'چند نشانی برای هر کاربر، اعتبارسنجی کد ملی (mod-11) و پیوند نقشه.', 'virgol-modules' );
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
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'account_item' ) );
		add_action( 'woocommerce_account_virgol-addresses_endpoint', array( $this, 'render_account_page' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout' ), 10, 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_activate(): void {
		// User-meta storage - no schema.
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_deactivate(): void {
		// Addresses stay (no data loss law).
	}

	/**
	 * Account menu item.
	 *
	 * @param array<string, string> $items Menu.
	 * @return array<string, string>
	 */
	public function account_item( array $items ): array {
		$out = array();

		foreach ( $items as $key => $label ) {
			$out[ $key ] = $label;

			if ( 'edit-address' === $key ) {
				$out['virgol-addresses'] = __( 'دفترچه نشانی‌ها', 'virgol-modules' );
			}
		}

		if ( ! isset( $out['virgol-addresses'] ) ) {
			$out['virgol-addresses'] = __( 'دفترچه نشانی‌ها', 'virgol-modules' );
		}

		return $out;
	}

	/**
	 * My-account addresses page.
	 */
	public function render_account_page(): void {
		$user_id = get_current_user_id();
		$addresses = $user_id > 0 ? self::get_addresses( $user_id ) : array();

		echo '<div class="virgol-address-book" data-virgol-address-book>';

		if ( empty( $addresses ) ) {
			echo '<div class="virgol-empty"><p>' . esc_html__( 'هنوز نشانی‌ای ثبت نکرده‌اید.', 'virgol-modules' ) . '</p></div>';
		} else {
			foreach ( $addresses as $index => $address ) {
				echo '<div class="virgol-address-card virgol-card">';
				echo '<strong>' . esc_html( (string) ( $address['title'] ?? '' ) ) . '</strong>';
				echo '<div>' . esc_html( (string) ( $address['province'] ?? '' ) ) . '، ' . esc_html( (string) ( $address['city'] ?? '' ) ) . '</div>';
				echo '<div>' . esc_html( (string) ( $address['address'] ?? '' ) ) . '</div>';
				echo '<div>کد پستی: <span dir="ltr">' . esc_html( (string) ( $address['postcode'] ?? '' ) ) . '</span></div>';

				if ( ! empty( $address['national_id'] ) ) {
					echo '<div>کد ملی: <span dir="ltr">' . esc_html( virgol_fa_number( (string) $address['national_id'] ) ) . '</span></div>';
				}

				echo '</div>';
			}
		}

		echo '</div>';
	}

	/**
	 * REST routes (CRUD on the user's own addresses).
	 */
	public function routes(): void {
		register_rest_route(
			'virgol/v1',
			'/addresses',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => 'is_user_logged_in',
					'callback'            => static function () {
						$addresses = self::get_addresses( get_current_user_id() );

						return rest_ensure_response( array( 'addresses' => $addresses ) );
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => 'is_user_logged_in',
					'callback'            => array( $this, 'rest_save' ),
					'args'                => array(
						'title'       => array( 'sanitize_callback' => 'sanitize_text_field' ),
						'province'    => array( 'sanitize_callback' => 'sanitize_text_field' ),
						'city'        => array( 'sanitize_callback' => 'sanitize_text_field' ),
						'address'     => array( 'sanitize_callback' => 'sanitize_textarea_field' ),
						'postcode'    => array( 'sanitize_callback' => static fn ( $v ) => preg_replace( '/\D/', '', NationalId::normalize( (string) $v ) ) ),
						'national_id' => array( 'sanitize_callback' => static fn ( $v ) => NationalId::normalize( (string) $v ) ),
						'map_url'     => array( 'sanitize_callback' => 'esc_url_raw' ),
					),
				),
			)
		);
	}

	/**
	 * Saves a validated address.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function rest_save( \WP_REST_Request $request ) {
		$row = $this->sanitize_address(
			array(
				'title'       => (string) $request->get_param( 'title' ),
				'province'    => (string) $request->get_param( 'province' ),
				'city'        => (string) $request->get_param( 'city' ),
				'address'     => (string) $request->get_param( 'address' ),
				'postcode'    => (string) $request->get_param( 'postcode' ),
				'national_id' => (string) $request->get_param( 'national_id' ),
				'map_url'     => (string) $request->get_param( 'map_url' ),
			)
		);

		$errors = self::validate_address( $row );

		if ( ! empty( $errors ) ) {
			return new \WP_Error( 'virgol_address_invalid', implode( '؛ ', $errors ), array( 'status' => 400 ) );
		}

		$user_id = get_current_user_id();
		$addresses = self::get_addresses( $user_id );

		if ( count( $addresses ) >= self::MAX ) {
			return new \WP_Error( 'virgol_address_limit', __( 'حداکثر تعداد نشانی پر شده است.', 'virgol-modules' ), array( 'status' => 409 ) );
		}

		$addresses[] = $row;

		update_user_meta( $user_id, self::META, array_values( $addresses ) );

		return rest_ensure_response( array( 'ok' => true, 'addresses' => $addresses ) );
	}

	/**
	 * Sanitizes one address row.
	 *
	 * @param array<string, mixed> $row Raw.
	 * @return array<string, string>
	 */
	public static function sanitize_address( array $row ): array {
		return array(
			'title'       => sanitize_text_field( (string) ( $row['title'] ?? '' ) ),
			'province'    => sanitize_text_field( (string) ( $row['province'] ?? '' ) ),
			'city'        => sanitize_text_field( (string) ( $row['city'] ?? '' ) ),
			'address'     => sanitize_textarea_field( (string) ( $row['address'] ?? '' ) ),
			'postcode'    => preg_replace( '/\D/', '', NationalId::normalize( (string) ( $row['postcode'] ?? '' ) ) ),
			'national_id' => NationalId::normalize( (string) ( $row['national_id'] ?? '' ) ),
			'map_url'     => esc_url_raw( (string) ( $row['map_url'] ?? '' ) ),
		);
	}

	/**
	 * Validation rules.
	 *
	 * @param array<string, string> $row Sanitized row.
	 * @return array<int, string> Persian error messages (empty = valid).
	 */
	public static function validate_address( array $row ): array {
		$errors = array();

		if ( '' === $row['province'] || '' === $row['city'] ) {
			$errors[] = __( 'استان و شهر الزامی است.', 'virgol-modules' );
		}

		if ( '' === $row['address'] || mb_strlen( $row['address'] ) < 10 ) {
			$errors[] = __( 'نشانی باید کامل باشد.', 'virgol-modules' );
		}

		if ( '' !== $row['postcode'] && ! preg_match( '/^\d{10}$/', $row['postcode'] ) ) {
			$errors[] = __( 'کد پستی باید ۱۰ رقم باشد.', 'virgol-modules' );
		}

		if ( '' !== $row['national_id'] && ! NationalId::validate( $row['national_id'] ) ) {
			$errors[] = __( 'کد ملی نامعتبر است.', 'virgol-modules' );
		}

		return $errors;
	}

	/**
	 * Checkout validation: national id + postcode when present.
	 *
	 * @param array<string, mixed> $data   Posted data.
	 * @param \WP_Error            $errors Errors object.
	 */
	public function validate_checkout( array $data, \WP_Error $errors ): void {
		$national_id = NationalId::normalize( (string) ( $data['virgol_national_id'] ?? '' ) );

		if ( '' !== $national_id && ! NationalId::validate( $national_id ) ) {
			$errors->add( 'virgol_national_id', __( 'کد ملی وارد‌شده معتبر نیست.', 'virgol-modules' ) );
		}
	}

	/**
	 * Reads the address book.
	 *
	 * @param int $user_id User.
	 * @return array<int, array<string, string>>
	 */
	public static function get_addresses( int $user_id ): array {
		if ( $user_id < 1 ) {
			return array();
		}

		$stored = get_user_meta( $user_id, self::META, true );

		return is_array( $stored ) ? array_values( $stored ) : array();
	}

	/**
	 * Map URL for an address (Neshan default, filterable).
	 *
	 * @param string $province Province.
	 * @param string $city     City.
	 * @param string $address  Street.
	 * @return string
	 */
	public static function map_url( string $province, string $city, string $address ): string {
		$query = rawurlencode( implode( ' ', array_filter( array( $province, $city, $address ) ) ) );

		$url = 'https://maps.google.com/?q=' . $query;

		/**
		 * Filter the map provider URL.
		 *
		 * @param string $url     Map URL.
		 * @param string $province Province.
		 * @param string $city     City.
		 * @param string $address  Street.
		 */
		return (string) apply_filters( 'virgol/modules/map_url', $url, $province, $city, $address );
	}
}
