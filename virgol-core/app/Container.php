<?php
/**
 * VIRGOL Core - Service container.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core;

use VIRGOL\Core\Contracts\ContainerInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Lazily-resolving, shared service container.
 */
final class Container implements ContainerInterface {

        /**
         * Registered factories keyed by id.
         *
         * @var array<string, callable>
         */
        private array $factories = array();

        /**
         * Resolved shared instances.
         *
         * @var array<string, object>
         */
        private array $instances = array();

        /**
         * {@inheritDoc}
         */
        public function singleton( string $id, callable $factory ): void {
                if ( isset( $this->factories[ $id ] ) || isset( $this->instances[ $id ] ) ) {
                        throw new \RuntimeException( sprintf( 'VIRGOL container: service "%s" is already registered.', $id ) );
                }

                $this->factories[ $id ] = $factory;
        }

        /**
         * {@inheritDoc}
         */
        public function get( string $id ): object {
                if ( isset( $this->instances[ $id ] ) ) {
                        return $this->instances[ $id ];
                }

                if ( ! isset( $this->factories[ $id ] ) ) {
                        throw new \RuntimeException( sprintf( 'VIRGOL container: unknown service "%s".', $id ) );
                }

                $factory = $this->factories[ $id ];
                $value   = $factory( $this );

                if ( ! is_object( $value ) ) {
                        throw new \RuntimeException( sprintf( 'VIRGOL container: service "%s" did not resolve to an object.', $id ) );
                }

                $this->instances[ $id ] = $value;

                return $value;
        }

        /**
         * {@inheritDoc}
         */
        public function has( string $id ): bool {
                return isset( $this->factories[ $id ] ) || isset( $this->instances[ $id ] );
        }

        /**
         * Binds a ready-made instance (e.g. a contract implementation provided
         * by another package through Kernel::provide()).
         *
         * @param string $id    Service id.
         * @param object $value Instance.
         */
        public function instance( string $id, object $value ): void {
                $this->instances[ $id ] = $value;
        }
}
