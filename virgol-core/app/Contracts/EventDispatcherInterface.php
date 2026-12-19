<?php
/**
 * VIRGOL Core - Event dispatcher contract.
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Cross-package event bus contract. Packages may also listen through the
 * official WordPress API: `add_action( 'virgol/event/<name>', ... )`.
 */
interface EventDispatcherInterface {

	/**
	 * Adds a listener.
	 *
	 * @param string   $event    Event name, e.g. `module_activated`.
	 * @param callable $listener Listener receiving the payload.
	 * @param int      $priority Lower runs first.
	 */
	public function listen( string $event, callable $listener, int $priority = 10 ): void;

	/**
	 * Removes a listener (or all listeners of the event when null).
	 *
	 * @param string        $event    Event name.
	 * @param callable|null $listener Specific listener or null.
	 * @param int|null      $priority Specific priority or null.
	 */
	public function remove( string $event, ?callable $listener = null, ?int $priority = null ): void;

	/**
	 * Dispatches an event to internal listeners and the WordPress hook API.
	 *
	 * @param string $event   Event name.
	 * @param mixed  $payload Payload passed to listeners.
	 * @return mixed The payload (pass-through).
	 */
	public function dispatch( string $event, $payload = null );
}
