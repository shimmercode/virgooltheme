<?php
/**
 * VIRGOL Core - Event dispatcher.
 *
 * Internal listener registry + official WordPress hook bridge
 * (`do_action( 'virgol/event/<name>' )`) so external packages never need
 * core internals - amendment 1 of architecture v1.2.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Events;

use VIRGOL\Core\Contracts\EventDispatcherInterface;
use VIRGOL\Core\Contracts\LoggerInterface;
use VIRGOL\Core\Contracts\SettingsStoreInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Event bus.
 */
final class EventDispatcher implements EventDispatcherInterface {

	/**
	 * Listeners: event => priority => [index => callable].
	 *
	 * @var array<string, array<int, array<int, callable>>>
	 */
	private array $listeners = array();

	/**
	 * Monotonic counter keeping insertion order inside a priority.
	 *
	 * @var int
	 */
	private int $sequence = 0;

	/**
	 * Settings (event logging toggle).
	 *
	 * @var SettingsStoreInterface|null
	 */
	private $settings;

	/**
	 * Logger.
	 *
	 * @var LoggerInterface|null
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param SettingsStoreInterface|null $settings Optional settings store.
	 * @param LoggerInterface|null        $logger   Optional logger.
	 */
	public function __construct( $settings = null, $logger = null ) {
		$this->settings = $settings;
		$this->logger   = $logger;
	}

	/**
	 * {@inheritDoc}
	 */
	public function listen( string $event, callable $listener, int $priority = 10 ): void {
		$this->listeners[ $event ][ $priority ][ $this->sequence++ ] = $listener;
	}

	/**
	 * {@inheritDoc}
	 */
	public function remove( string $event, ?callable $listener = null, ?int $priority = null ): void {
		if ( ! isset( $this->listeners[ $event ] ) ) {
			return;
		}

		if ( null === $listener && null === $priority ) {
			unset( $this->listeners[ $event ] );
			return;
		}

		foreach ( $this->listeners[ $event ] as $prio => $entries ) {
			if ( null !== $priority && $prio !== $priority ) {
				continue;
			}

			foreach ( $entries as $index => $cb ) {
				if ( null === $listener || $cb === $listener ) {
					unset( $this->listeners[ $event ][ $prio ][ $index ] );
				}
			}

			if ( empty( $this->listeners[ $event ][ $prio ] ) ) {
				unset( $this->listeners[ $event ][ $prio ] );
			}
		}

		if ( empty( $this->listeners[ $event ] ) ) {
			unset( $this->listeners[ $event ] );
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function dispatch( string $event, $payload = null ) {
		if ( isset( $this->listeners[ $event ] ) ) {
			$priorities = $this->listeners[ $event ];
			ksort( $priorities );

			foreach ( $priorities as $entries ) {
				foreach ( $entries as $listener ) {
					call_user_func( $listener, $payload );
				}
			}
		}

		/**
		 * Official WordPress bridge for every VIRGOL event.
		 *
		 * @param mixed $payload Event payload.
		 */
		do_action( 'virgol/event/' . $event, $payload );

		if ( $this->settings && $this->logger && $this->settings->get( 'logging.log_events' ) ) {
			$this->logger->debug(
				'event: ' . $event,
				array( 'payload' => is_object( $payload ) || is_array( $payload ) ? $payload : (string) $payload ),
				'events'
			);
		}

		return $payload;
	}
}
