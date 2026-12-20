<?php
/**
 * Minimal replacements for the third-party code that WooCommerce's release build
 * bundles and the GitHub source tag does not. Nothing here re-declares a WordPress
 * or WooCommerce function; the harness only needs the plugin to boot and to serve
 * real catalogue data, so anything WP.com-related answers honestly "not connected".
 */

if ( ! class_exists( 'VIRGOL_WC_Vendor_Constants' ) ) {
	/**
	 * Stand-in for the Jetpack Constants package.
	 */
	class VIRGOL_WC_Vendor_Constants {

		/** @var array<string, mixed> */
		private static $constants = array();

		/**
		 * @param string $name    Constant name.
		 * @param mixed  $default Fallback.
		 * @return mixed
		 */
		public static function get( $name, $default = null ) {
			if ( array_key_exists( $name, self::$constants ) ) {
				return self::$constants[ $name ];
			}
			return defined( $name ) ? constant( $name ) : $default;
		}

		/**
		 * @param string $name    Constant name.
		 * @param mixed  $default Fallback.
		 * @return mixed
		 */
		public static function get_constant( $name, $default = null ) {
			return self::get( $name, $default );
		}

		/**
		 * @param string $name Constant name.
		 * @return bool
		 */
		public static function is_true( $name ) {
			return in_array( self::get( $name ), array( true, 'true', '1', 1 ), true );
		}


		/**
		 * @param string $name Constant name.
		 * @return bool
		 */
		public static function is_defined( $name ) {
			return defined( $name ) || array_key_exists( $name, self::$constants );
		}

		/**
		 * @param string $name  Constant name.
		 * @param mixed  $value Value.
		 * @return bool
		 */
		public static function define( $name, $value = true ) {
			if ( defined( $name ) ) {
				return false;
			}
			self::$constants[ $name ] = $value;
			return true;
		}
	}
}

if ( ! class_exists( 'Automattic\Jetpack\Constants' ) ) {
	class_alias( 'VIRGOL_WC_Vendor_Constants', 'Automattic\Jetpack\Constants' );
}

if ( ! class_exists( 'VIRGOL_WC_Jetpack_Connection_Manager' ) ) {
	/**
	 * Stand-in for Jetpack's connection manager.
	 */
	class VIRGOL_WC_Jetpack_Connection_Manager {

		/** @var string */
		private $slug;

		/**
		 * @param string $slug Connection slug.
		 */
		public function __construct( $slug = 'woocommerce' ) {
			$this->slug = $slug;
		}

		/** @return bool */
		public function is_connected() {
			return false;
		}

		/** @return bool */
		public function has_connected_owner() {
			return false;
		}

		/** @return bool */
		public function is_connection_owner() {
			return false;
		}

		/** @return bool */
		public function is_active() {
			return false;
		}

		/**
		 * @param int|null $user_id User id.
		 * @return bool
		 */
		public function is_user_connected( $user_id = null ) {
			return false;
		}

		/**
		 * @param bool $from  Registration source.
		 * @param bool $force Force.
		 * @return WP_Error
		 */
		public function try_registration( $from = false, $force = false ) {
			return new WP_Error( 'jetpack_connection_absent', 'The Jetpack connection package is not available in this harness.' );
		}

		/** @return array */
		public function get_connected_plugins() {
			return array();
		}
	}
}

if ( ! class_exists( 'Automattic\Jetpack\Connection\Manager' ) ) {
	class_alias( 'VIRGOL_WC_Jetpack_Connection_Manager', 'Automattic\Jetpack\Connection\Manager' );
}

if ( ! class_exists( 'VIRGOL_WC_Jetpack_Config' ) ) {
	/**
	 * Stand-in for Jetpack's Config package: it stores configuration that only the
	 * Jetpack connection would consume, so the harness accepts and ignores it.
	 */
	class VIRGOL_WC_Jetpack_Config {

		/** @var array<string, mixed> */
		private static $config = array();

		/**
		 * @param string $key   Config key.
		 * @param mixed  $value Value.
		 * @return void
		 */
		public function ensure( $key, $value = null ) {
			self::$config[ $key ] = $value;
		}
	}
}

if ( ! class_exists( 'Automattic\Jetpack\Config' ) ) {
	class_alias( 'VIRGOL_WC_Jetpack_Config', 'Automattic\Jetpack\Config' );
}
