<?php
/**
 * Tiny subset of Composer's ClassLoader, enough for WooCommerce's PSR-4 fallback.
 */
namespace Composer\Autoload;

if ( ! class_exists( __NAMESPACE__ . '\\ClassLoader' ) ) {
	class ClassLoader {
		/** @var array<string, array<int, string>> */
		private $prefixes = array();

		/**
		 * Registers a PSR-4 prefix.
		 *
		 * @param string                   $prefix Namespace prefix.
		 * @param string|array<int,string> $paths  Path(s).
		 * @return void
		 */
		public function setPsr4( $prefix, $paths ) {
			$this->prefixes[ $prefix ] = (array) $paths;
		}

		/**
		 * Registers this loader on the SPL stack.
		 *
		 * @return void
		 */
		public function register() {
			spl_autoload_register( array( $this, 'loadClass' ) );
		}

		/**
		 * Resolves a class name.
		 *
		 * @param string $class Class name.
		 * @return bool
		 */
		public function loadClass( $class ) {
			foreach ( $this->prefixes as $prefix => $paths ) {
				if ( 0 !== strpos( $class, $prefix ) ) {
					continue;
				}
				$relative = str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				foreach ( $paths as $path ) {
					$file = rtrim( $path, '/' ) . '/' . $relative;
					if ( is_readable( $file ) ) {
						require $file;
						return true;
					}
				}
			}
			return false;
		}
	}
}
