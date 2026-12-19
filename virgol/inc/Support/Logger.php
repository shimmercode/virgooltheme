<?php
/**
 * Lightweight logger.
 *
 * Writes only when WP_DEBUG is on, so production sites stay quiet.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Debug logger with a fixed prefix.
 */
final class Logger {

	/**
	 * Log a debug message.
	 *
	 * @param string $message Message.
	 * @param array<string, mixed> $context Optional context.
	 */
	public function debug( string $message, array $context = array() ): void {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			return;
		}

		$this->write( 'debug', $message, $context );
	}

	/**
	 * Log an error.
	 *
	 * @param string $message Message.
	 * @param array<string, mixed> $context Optional context.
	 */
	public function error( string $message, array $context = array() ): void {
		$this->write( 'error', $message, $context );
	}

	/**
	 * Write a line to the debug log.
	 *
	 * @param string $level   Level.
	 * @param string $message Message.
	 * @param array<string, mixed> $context Context.
	 */
	private function write( string $level, string $message, array $context ): void {
		$line = sprintf( '[virgol][%s] %s', $level, $message );

		if ( $context ) {
			$line .= ' ' . wp_json_encode( $context );
		}

		error_log( $line ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional, debug-gated.
	}
}
