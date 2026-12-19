<?php
/**
 * VIRGOL Modules - Iranian national ID (کد ملی) validation (VGL-051).
 *
 * Official mod-11 algorithm: 10 digits, checksum digit weighted 2..10.
 *
 * @package VIRGOL\Modules\Support
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Support;

defined( 'ABSPATH' ) || exit;

/**
 * National ID validator.
 */
final class NationalId {

	/**
	 * Validates a کد ملی (Persian digits normalized first).
	 *
	 * @param string $code Raw input (Latin or Persian digits).
	 * @return bool
	 */
	public static function validate( string $code ): bool {
		$code = self::normalize( $code );

		if ( 10 !== strlen( $code ) || ! ctype_digit( $code ) ) {
			return false;
		}

		// All-same-digit codes are invalid (0000000000 etc.).
		if ( preg_match( '/^(\d)\1{9}$/', $code ) ) {
			return false;
		}

		$sum = 0;

		for ( $i = 0; $i < 9; $i++ ) {
			$sum += ( (int) $code[ $i ] ) * ( 10 - $i );
		}

		$remainder = $sum % 11;
		$check     = (int) $code[9];

		if ( $remainder < 2 ) {
			return $check === $remainder;
		}

		return $check === 11 - $remainder;
	}

	/**
	 * Normalizes Persian/Arabic digits to Latin and strips separators.
	 *
	 * @param string $input Raw.
	 * @return string
	 */
	public static function normalize( string $input ): string {
		$fa = array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' );
		$ar = array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' );

		$input = strtr( $input, $fa + $ar );

		return preg_replace( '/[\s\-]/', '', $input ) ?? '';
	}

	/**
	 * Normalizes a mobile number to the 9xxxxxxxxx canonical form (98 prefix
	 * variants accepted).
	 *
	 * @param string $input Raw.
	 * @return string Canonical 09xxxxxxxxx or ''.
	 */
	public static function normalize_mobile( string $input ): string {
		$input = self::normalize( $input );
		$input = preg_replace( '/^\+?98/', '0', $input ) ?? $input;
		$input = preg_replace( '/^9(\d{9})$/', '09$1', $input ) ?? $input;

		if ( preg_match( '/^09\d{9}$/', $input ) ) {
			return $input;
		}

		return '';
	}
}
