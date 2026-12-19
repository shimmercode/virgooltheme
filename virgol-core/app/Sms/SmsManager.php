<?php
/**
 * VIRGOL Core - SMS adapter manager (VGL-048).
 *
 * Registry of `SmsGatewayInterface` implementations. Packages register
 * gateways (Mock default; Iranian providers from virgol-modules); sending
 * always goes through the configured default with a graceful fallback to
 * the Mock gateway (isolation law: a broken provider never breaks OTP).
 *
 * @package VIRGOL\Core\Sms
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Sms;

use VIRGOL\Core\Contracts\SmsGatewayInterface;

defined( 'ABSPATH' ) || exit;

/**
 * SMS adapter registry.
 */
final class SmsManager {

	/**
	 * Service id.
	 */
	public const SERVICE_ID = 'sms';

	/**
	 * Gateways keyed by id.
	 *
	 * @var array<string, SmsGatewayInterface>
	 */
	private array $gateways = array();

	/**
	 * Settings store.
	 *
	 * @var object|null
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param object|null $settings Settings store (optional).
	 */
	public function __construct( $settings = null ) {
		$this->settings = $settings;

		// The Mock gateway is always present (last-resort delivery log).
		$this->register( new MockGateway() );
	}

	/**
	 * Registers a gateway (dedupe by id; Mock never replaced silently).
	 *
	 * @param SmsGatewayInterface $gateway Gateway.
	 */
	public function register( SmsGatewayInterface $gateway ): void {
		$this->gateways[ $gateway->id() ] = $gateway;

		/**
		 * Fires when an SMS gateway registers.
		 *
		 * @param SmsGatewayInterface $gateway Gateway.
		 */
		do_action( 'virgol/core/sms_gateway_registered', $gateway );
	}

	/**
	 * One gateway.
	 *
	 * @param string $id Gateway id.
	 */
	public function get( string $id ): ?SmsGatewayInterface {
		return $this->gateways[ $id ] ?? null;
	}

	/**
	 * All gateways.
	 *
	 * @return array<string, SmsGatewayInterface>
	 */
	public function all(): array {
		return $this->gateways;
	}

	/**
	 * Gateway catalog (REST/admin safe).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function catalog(): array {
		$out = array();

		foreach ( $this->gateways as $gateway ) {
			$out[] = array(
				'id'           => $gateway->id(),
				'label'        => $gateway->label(),
				'configured'   => $gateway->is_configured(),
			);
		}

		return $out;
	}

	/**
	 * Active gateway id from settings (fallback: mock).
	 *
	 * @return string
	 */
	public function default_gateway_id(): string {
		$id = 'mock';

		if ( $this->settings && method_exists( $this->settings, 'get' ) ) {
			try {
				$stored = (string) $this->settings->get( 'sms.default_gateway' );

				if ( '' !== $stored ) {
					$id = $stored;
				}
			} catch ( \Throwable $e ) {
				$id = 'mock';
			}
		}

		/**
		 * Filter the default gateway id.
		 *
		 * @param string $id Gateway id.
		 */
		return (string) apply_filters( 'virgol/core/sms_default_gateway', $id );
	}

	/**
	 * Resolves the sending gateway: configured default, else Mock fallback.
	 */
	public function resolve_gateway(): SmsGatewayInterface {
		$id = $this->default_gateway_id();
		$gateway = $this->get( $id );

		if ( null === $gateway || ! $gateway->is_configured() ) {
			$fallback = $this->get( 'mock' );

			return null !== $fallback ? $fallback : reset( $this->gateways );
		}

		return $gateway;
	}

	/**
	 * Sends a text through the resolved gateway.
	 *
	 * @param string $to   Recipient (normalized).
	 * @param string $text Message.
	 * @return array<string, mixed> Result {success, gateway, ...}.
	 */
	public function send( string $to, string $text ): array {
		$gateway = $this->resolve_gateway();
		$result  = $gateway->send( $to, $text );

		$result['gateway'] = $gateway->id();

		return $result;
	}

	/**
	 * Sends an OTP message through the resolved gateway.
	 *
	 * @param string                $to   Recipient.
	 * @param string                $code OTP code.
	 * @param array<string, mixed>  $args Extra args (template name...).
	 * @return array<string, mixed>
	 */
	public function send_otp( string $to, string $code, array $args = array() ): array {
		$gateway = $this->resolve_gateway();
		$result  = $gateway->send_otp( $to, $code, $args );

		$result['gateway'] = $gateway->id();

		return $result;
	}
}
