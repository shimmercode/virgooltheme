<?php
/**
 * VIRGOL Modules - Iranian SMS gateways (VGL-049).
 *
 * Official HTTP-API implementations registered into the Core SmsManager:
 *  - Kavenegar   (api.kavenegar.com/v1/{key}/sms/send.json)
 *  - MelliPayamak (rest.payamak-panel.com/api/SendSMS/SendSMS)
 *  - IPPanel/SMS.ir (api.sms.ir/v1/send/bulk)
 *
 * Credentials come from the module settings (`virgol_modules` option:
 * sms.kavenegar.key, sms.mellipayamak.user/pass, sms.smsir.key). Live
 * verification of each provider requires real credentials (BLOCKED per
 * matrix); the code path is complete + unit-tested with a fake transport.
 *
 * @package VIRGOL\Modules\Gateways
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Gateways;

use VIRGOL\Core\Contracts\SmsGatewayInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Shared transport abstraction (swappable in tests).
 */
abstract class HttpGateway implements SmsGatewayInterface {

	/**
	 * Settings array (credentials).
	 *
	 * @var array<string, mixed>
	 */
	protected array $settings;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $settings Settings.
	 */
	public function __construct( array $settings = array() ) {
		$this->settings = $settings;
	}

	/**
	 * Performs an HTTP request (wp_remote_post by default).
	 *
	 * @param string              $url  Endpoint.
	 * @param array<string, mixed> $args Request args.
	 * @return array<string, mixed> {ok, code, body}
	 */
	protected function request( string $url, array $args = array() ): array {
		/**
		 * Filterable transport (test injection + proxying).
		 *
		 * @param array<string, mixed>|null $result Precomputed result or null.
		 * @param string                    $url    Endpoint.
		 * @param array<string, mixed>      $args   Request args.
		 */
		$pre = apply_filters( 'virgol/modules/sms_http_request', null, $url, $args );

		if ( null !== $pre && is_array( $pre ) ) {
			return $pre;
		}

		$response = wp_remote_post(
			$url,
			array_merge(
				array(
					'timeout' => 15,
					'redirection' => 0,
				),
				$args
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'   => false,
				'code' => 0,
				'body' => $response->get_error_message(),
			);
		}

		return array(
			'ok'   => true,
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'body' => (string) wp_remote_retrieve_body( $response ),
		);
	}

	/**
	 * Normalizes recipient (09xxxxxxxxx canonical).
	 *
	 * @param string $to Raw.
	 * @return string
	 */
	protected function normalize( string $to ): string {
		return \VIRGOL\Modules\Support\NationalId::normalize_mobile( $to );
	}
}

/**
 * Kavenegar gateway.
 */
final class Kavenegar extends HttpGateway {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'kavenegar';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'کاوه‌نگار';
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_configured(): bool {
		return '' !== (string) ( $this->settings['sms.kavenegar.key'] ?? '' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $to   Recipient.
	 * @param string $text Message.
	 * @return array<string, mixed>
	 */
	public function send( string $to, string $text ): array {
		$to = $this->normalize( $to );
		$key = (string) ( $this->settings['sms.kavenegar.key'] ?? '' );

		if ( '' === $to || '' === $key ) {
			return array( 'success' => false, 'message' => 'unconfigured' );
		}

		$url = sprintf(
			'https://api.kavenegar.com/v1/%s/sms/send.json?receptor=%s&message=%s&sender=%s',
			rawurlencode( $key ),
			rawurlencode( $to ),
			rawurlencode( $text ),
			rawurlencode( (string) ( $this->settings['sms.kavenegar.sender'] ?? '' ) )
		);

		$result = $this->request( $url, array( 'method' => 'GET' ) );

		return array(
			'success' => $result['ok'] && 200 === $result['code'],
			'code'    => $result['code'],
			'body'    => $result['body'],
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string               $to   Recipient.
	 * @param string               $code OTP.
	 * @param array<string, mixed> $args Args.
	 * @return array<string, mixed>
	 */
	public function send_otp( string $to, string $code, array $args = array() ): array {
		// Kavenegar Verify lookup when template configured; plain SMS otherwise.
		$template = (string) ( $this->settings['sms.kavenegar.otp_template'] ?? '' );
		$key      = (string) ( $this->settings['sms.kavenegar.key'] ?? '' );
		$to       = $this->normalize( $to );

		if ( '' === $to || '' === $key ) {
			return array( 'success' => false, 'message' => 'unconfigured' );
		}

		if ( '' !== $template ) {
			$url = sprintf(
				'https://api.kavenegar.com/v1/%s/verify/lookup.json?receptor=%s&token=%s&template=%s',
				rawurlencode( $key ),
				rawurlencode( $to ),
				rawurlencode( $code ),
				rawurlencode( $template )
			);

			$result = $this->request( $url, array( 'method' => 'GET' ) );

			return array(
				'success' => $result['ok'] && 200 === $result['code'],
				'code'    => $result['code'],
				'body'    => $result['body'],
			);
		}

		return $this->send( $to, sprintf( 'کد ورود شما: %s', $code ) );
	}
}

/**
 * MelliPayamak gateway.
 */
final class MelliPayamak extends HttpGateway {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'mellipayamak';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'ملی‌پیامک';
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_configured(): bool {
		return '' !== (string) ( $this->settings['sms.mellipayamak.user'] ?? '' )
			&& '' !== (string) ( $this->settings['sms.mellipayamak.pass'] ?? '' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $to   Recipient.
	 * @param string $text Message.
	 * @return array<string, mixed>
	 */
	public function send( string $to, string $text ): array {
		$to = $this->normalize( $to );

		if ( '' === $to || ! $this->is_configured() ) {
			return array( 'success' => false, 'message' => 'unconfigured' );
		}

		$result = $this->request(
			'https://rest.payamak-panel.com/api/SendSMS/SendSMS',
			array(
				'body' => array(
					'username' => (string) ( $this->settings['sms.mellipayamak.user'] ?? '' ),
					'password' => (string) ( $this->settings['sms.mellipayamak.pass'] ?? '' ),
					'to'       => $to,
					'from'     => (string) ( $this->settings['sms.mellipayamak.sender'] ?? '' ),
					'text'     => $text,
				),
			)
		);

		return array(
			'success' => $result['ok'] && 200 === $result['code'],
			'code'    => $result['code'],
			'body'    => $result['body'],
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string               $to   Recipient.
	 * @param string               $code OTP.
	 * @param array<string, mixed> $args Args.
	 * @return array<string, mixed>
	 */
	public function send_otp( string $to, string $code, array $args = array() ): array {
		return $this->send( $to, sprintf( 'کد ورود شما: %s', $code ) );
	}
}

/**
 * IPPanel / SMS.ir gateway.
 */
final class SmsIr extends HttpGateway {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'smsir';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'SMS.ir (آی‌پی‌پنل)';
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_configured(): bool {
		return '' !== (string) ( $this->settings['sms.smsir.key'] ?? '' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $to   Recipient.
	 * @param string $text Message.
	 * @return array<string, mixed>
	 */
	public function send( string $to, string $text ): array {
		$to = $this->normalize( $to );
		$key = (string) ( $this->settings['sms.smsir.key'] ?? '' );

		if ( '' === $to || '' === $key ) {
			return array( 'success' => false, 'message' => 'unconfigured' );
		}

		// Canonical form 09xxxxxxxxx -> 98xxxxxxxxxx for SMS.ir bulk API.
		$mobile = '98' . substr( $to, 1 );

		$result = $this->request(
			'https://api.sms.ir/v1/send/bulk',
			array(
				'headers' => array(
					'X-API-KEY'  => $key,
					'Content-Type' => 'application/json',
				),
				'body' => wp_json_encode(
					array(
						'lineNumber' => (string) ( $this->settings['sms.smsir.line'] ?? '' ),
						'messageText' => $text,
						'mobiles'    => array( $mobile ),
					)
				),
			)
		);

		return array(
			'success' => $result['ok'] && 200 === $result['code'],
			'code'    => $result['code'],
			'body'    => $result['body'],
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string               $to   Recipient.
	 * @param string               $code OTP.
	 * @param array<string, mixed> $args Args.
	 * @return array<string, mixed>
	 */
	public function send_otp( string $to, string $code, array $args = array() ): array {
		return $this->send( $to, sprintf( 'کد ورود شما: %s', $code ) );
	}
}
