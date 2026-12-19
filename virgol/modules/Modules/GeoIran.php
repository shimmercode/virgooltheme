<?php
/**
 * VIRGOL Modules - Geo module (VGL-050).
 *
 * Province/city REST endpoints, checkout city SELECT (official
 * woocommerce_form_field filters) and product city filter wiring through
 * the child filter route (`virgol/shop/filter_query_args`).
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;
use VIRGOL\Modules\Data\IranGeo;

defined( 'ABSPATH' ) || exit;

/**
 * Geo module.
 */
final class GeoIran implements ModuleInterface {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'geo-iran';
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'استان/شهر ایران', 'virgol-modules' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return __( 'انتخاب استان/شهر در تسویه‌حساب، فیلتر شهر محصولات و دیتاست کامل استان‌ها.', 'virgol-modules' );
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
		add_filter( 'woocommerce_states', array( $this, 'states' ) );

		// City select on checkout (official WC checkout fields filter).
		add_filter( 'woocommerce_checkout_fields', array( $this, 'checkout_fields' ) );

		// Product city filter support in the child AJAX route.
		add_filter( 'virgol/shop/filter_query_args', array( $this, 'filter_query_args' ), 10, 2 );

		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_activate(): void {
		// Dataset ships with the package - nothing to migrate.
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_deactivate(): void {
		// Dataset removal is a no-op (no data loss law).
	}

	/**
	 * REST routes.
	 */
	public function routes(): void {
		register_rest_route(
			'virgol/v1',
			'/geo/provinces',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function () {
					return rest_ensure_response( array( 'provinces' => IranGeo::provinces() ) );
				},
			)
		);

		register_rest_route(
			'virgol/v1',
			'/geo/cities',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'rest_cities' ),
				'args'                => array(
					'province' => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
				),
			)
		);
	}

	/**
	 * Cities endpoint.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function rest_cities( \WP_REST_Request $request ) {
		$cities = IranGeo::cities( (string) $request->get_param( 'province' ) );

		if ( empty( $cities ) ) {
			return new \WP_Error( 'virgol_geo_unknown_province', __( 'استان یافت نشد.', 'virgol-modules' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( array( 'cities' => $cities ) );
	}

	/**
	 * WC states: Iranian provinces (official woocommerce_states filter).
	 *
	 * @param array<string, mixed> $states Existing states.
	 * @return array<string, mixed>
	 */
	public function states( array $states ): array {
		$provinces = array();

		foreach ( IranGeo::provinces() as $province ) {
			$provinces[ $province ] = $province;
		}

		return array( 'IR' => $provinces );
	}

	/**
	 * Checkout: city becomes a SELECT bound to the chosen state.
	 *
	 * @param array<string, mixed> $fields Checkout fields.
	 * @return array<string, mixed>
	 */
	public function checkout_fields( array $fields ): array {
		foreach ( array( 'billing', 'shipping' ) as $group ) {
			if ( isset( $fields[ $group ]['city'] ) && is_array( $fields[ $group ]['city'] ) ) {
				$fields[ $group ]['city']['type']    = 'select';
				$fields[ $group ]['city']['options'] = $this->city_options();
				$fields[ $group ]['city']['class']   = array( 'form-row-wide', 'virgol-city-select' );
			}
		}

		return $fields;
	}

	/**
	 * City options (all cities, JS narrows by state).
	 *
	 * @return array<string, string>
	 */
	private function city_options(): array {
		$options = array( '' => __( 'انتخاب شهر', 'virgol-modules' ) );

		foreach ( IranGeo::data() as $province => $cities ) {
			foreach ( $cities as $city ) {
				$options[ $city ] = $city;
			}
		}

		return $options;
	}

	/**
	 * Adds city filter to the shop filter query (meta `_virgol_city`).
	 *
	 * @param array<string, mixed> $query_args Query args.
	 * @param \WP_REST_Request     $request    Request.
	 * @return array<string, mixed>
	 */
	public function filter_query_args( array $query_args, \WP_REST_Request $request ): array {
		$city = sanitize_text_field( (string) $request->get_param( 'city' ) );

		if ( '' === $city ) {
			return $query_args;
		}

		/*
		 * The shop filter runs through WooCommerce's product query, which ignores a
		 * raw `meta_query`; the adapter's `meta` list is translated inside
		 * WooCommerce's own query builder instead.
		 */
		$meta = isset( $query_args['meta'] ) && is_array( $query_args['meta'] ) ? $query_args['meta'] : array();

		$meta[] = array(
			'key'     => '_virgol_city',
			'value'   => $city,
			'compare' => '=',
		);

		$query_args['meta'] = $meta;

		return $query_args;
	}

	/**
	 * City picker JS on checkout/shop.
	 */
	public function assets(): void {
		if ( ! is_cart() && ! is_checkout() && ! is_shop() && ! is_product_taxonomy() ) {
			return;
		}

		$js = VIRGOL_MODULES_DIR . 'assets/js/geo.js';

		if ( is_file( $js ) ) {
			wp_enqueue_script( 'virgol-geo', VIRGOL_MODULES_URL . 'assets/js/geo.js', array(), (string) filemtime( $js ), true );
			wp_localize_script(
				'virgol-geo',
				'VirgolGeo',
				array(
					'restRoot'   => esc_url_raw( rest_url( 'virgol/v1' ) ),
					'provinces'  => IranGeo::provinces(),
				)
			);
		}
	}
}
