<?php
/**
 * VIRGOL Core - Mock SMS gateway (VGL-048).
 *
 * Always-configured gateway used as the default fallback: instead of a
 * network call, the message is logged (virgol_logs channel `sms`) and the
 * OTP code is exposed to admins through the `virgol/core/mock_otp` filter
 * for controlled testing. Real providers (virgol-modules) register
 * alongside; production switches through `sms.default_gateway`.
 *
 * @package VIRGOL\Core\Sms
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Sms;

use VIRGOL\Core\Contracts\SmsGatewayInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Mock gateway.
 */
final class MockGateway implements SmsGatewayInterface {

	/**
	 * In-request delivery log (introspection/tests).
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $sent = array();

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'mock';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'Mock (تست داخلی)', 'virgol-core' );
	}

	/**
	 * {@inheritDoc} Always configured.
	 */
	public function is_configured(): bool {
		return true;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $to   Recipient.
	 * @param string $text Message.
	 * @return array<string, mixed>
	 */
	public function send( string $to, string $text ): array {
		$this->sent[] = array(
			'to'        => $to,
			'text'      => $text,
			'type'      => 'text',
			'timestamp' => gmdate( 'c' ),
		);

		$this->log( $to, $text );

		return array(
			'success' => true,
			'mock'    => true,
			'message' => 'mock:logged',
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string               $to   Recipient.
	 * @param string               $code OTP code.
	 * @param array<string, mixed> $args Args.
	 * @return array<string, mixed>
	 */
	public function send_otp( string $to, string $code, array $args = array() ): array {
		$this->sent[] = array(
			'to'        => $to,
			'code'      => $code,
			'type'      => 'otp',
			'timestamp' => gmdate( 'c' ),
		);

		$this->log( $to, 'کد یکبار مصرف: ' . $code );

		return array(
			'success' => true,
			'mock'    => true,
			'code'    => $code, // Mock exposes the code for controlled testing.
		);
	}

	/**
	 * Sent log (tests/introspection).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function sent_log(): array {
		return $this->sent;
	}

	/**
	 * Structured log entry (when logger available).
	 *
	 * @param string $to   Recipient.
	 * @param string $text Message.
	 */
	private function log( string $to, string $text ): void {
		if ( ! function_exists( 'virgol' ) ) {
			return;
		}

		try {
			$logger = virgol()->logger();

			if ( $logger && method_exists( $logger, 'info' ) ) {
				$logger->info( 'mock sms delivered', array( 'to' => $to, 'text' => $text ), 'sms' );
			}
		} catch ( \Throwable $e ) {
			// Logging is best-effort in the mock path.
		}
	}
}
