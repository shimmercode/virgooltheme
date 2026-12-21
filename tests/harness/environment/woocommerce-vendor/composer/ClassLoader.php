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

		/**
		 * The scoped PSR-4 map, in Composer's shape.
		 *
		 * WooCommerce 11 reads this to validate its own PSR-4 fallback
		 * (`src/Autoloader.php`), so the stand-in must expose it or the fallback
		 * silently declines to register. Composer's real signature has no return
		 * type; keeping that shape matters, because WooCommerce explicitly guards
		 * against a non-array return.
		 *
		 * @return array<string, array<int, string>>
		 */
		public function getPrefixesPsr4() {
			return $this->prefixes;
		}

		/**
		 * Resolves a class name to a file path without including it.
		 *
		 * @param string $class Class name.
		 * @return string|false
		 */
		public function findFile( $class ) {
			foreach ( $this->prefixes as $prefix => $paths ) {
				if ( 0 !== strpos( $class, $prefix ) ) {
					continue;
				}
				$relative = str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				foreach ( (array) $paths as $path ) {
					$file = rtrim( $path, '/' ) . '/' . $relative;
					if ( is_readable( $file ) ) {
						return $file;
					}
				}
			}
			return false;
		}
	}
}
