<?php
/**
 * VIRGOL Core - SMS gateway contract (adapter pattern).
 *
 * @package VIRGOL\Core\Contracts
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Adapter contract for SMS providers. A built-in Mock gateway is used for
 * staging tests; the real provider is selected by the project owner before
 * any production SMS goes out.
 */
interface SmsGatewayInterface {

	/**
	 * Gateway id, e.g. `mock`, `kavenegar`, `ghasedak`.
	 */
	public function id(): string;

	/**
	 * Persian label shown in the VIRGOL dashboard.
	 */
	public function label(): string;

	/**
	 * True when required credentials/settings are present.
	 */
	public function is_configured(): bool;

	/**
	 * Sends a plain text message.
	 *
	 * @param string $to   Recipient number (E.164 or local Iranian format).
	 * @param string $text Message body.
	 *
	 * @return array{ok:bool,message_id?:string,error?:string}
	 */
	public function send( string $to, string $text ): array;

	/**
	 * Sends a verification (OTP) message through the provider template.
	 *
	 * @param string $to   Recipient number.
	 * @param string $code OTP code.
	 * @param array  $args Extra provider args (template id, tokens...).
	 *
	 * @return array{ok:bool,message_id?:string,error?:string}
	 */
	public function send_otp( string $to, string $code, array $args = [] ): array;
}
