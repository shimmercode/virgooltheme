<?php
/**
 * VIRGOL Modules - SMS adapters service (VGL-048/049).
 *
 * Registers the Iranian provider gateways into the Core SmsManager.
 * Credentials live in the `virgol_modules_settings` option; providers
 * without credentials report is_configured()=false and never get selected.
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * SMS adapters.
 */
final class SmsAdapters {

	/**
	 * Settings option name.
	 */
	public const OPTION = 'virgol_modules_settings';

	/**
	 * Registers gateways into the Core registry.
	 *
	 * @param object $sms_manager Core SmsManager.
	 */
	public function register_gateways( object $sms_manager ): void {
		require_once VIRGOL_MODULES_DIR . 'Gateways/IranGateways.php';

		$settings = (array) get_option( self::OPTION, array() );

		$gateways = array(
			new \VIRGOL\Modules\Gateways\Kavenegar( $settings ),
			new \VIRGOL\Modules\Gateways\MelliPayamak( $settings ),
			new \VIRGOL\Modules\Gateways\SmsIr( $settings ),
		);

		foreach ( $gateways as $gateway ) {
			if ( method_exists( $sms_manager, 'register' ) ) {
				$sms_manager->register( $gateway );
			}
		}
	}

	/**
	 * Settings for the admin SMS tab.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function settings_fields(): array {
		return array(
			'sms.kavenegar.key'           => array( 'type' => 'string', 'default' => '', 'label' => 'کلید API کاوه‌نگار' ),
			'sms.kavenegar.sender'        => array( 'type' => 'string', 'default' => '', 'label' => 'شماره خط کاوه‌نگار' ),
			'sms.kavenegar.otp_template'  => array( 'type' => 'string', 'default' => '', 'label' => 'نام قالب OTP کاوه‌نگار (اختیاری)' ),
			'sms.mellipayamak.user'       => array( 'type' => 'string', 'default' => '', 'label' => 'نام کاربری ملی‌پیامک' ),
			'sms.mellipayamak.pass'       => array( 'type' => 'string', 'default' => '', 'label' => 'رمز ملی‌پیامک' ),
			'sms.mellipayamak.sender'     => array( 'type' => 'string', 'default' => '', 'label' => 'شماره خط ملی‌پیامک' ),
			'sms.smsir.key'               => array( 'type' => 'string', 'default' => '', 'label' => 'کلید API SMS.ir' ),
			'sms.smsir.line'              => array( 'type' => 'string', 'default' => '', 'label' => 'شماره خط SMS.ir' ),
		);
	}
}
