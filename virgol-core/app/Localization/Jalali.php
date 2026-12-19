<?php
/**
 * VIRGOL Core - Jalali calendar (VGL-055).
 *
 * Pure-PHP Gregorian <-> Jalali conversion (Birashk-derived algorithm used
 * widely for Iranian commerce), Persian date formatting and Persian-digit
 * money helpers. No external dependencies, PHP 7.4 compatible.
 *
 * @package VIRGOL\Core\Localization
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Localization;

defined( 'ABSPATH' ) || exit;

/**
 * Jalali calendar.
 */
final class Jalali {

	/**
	 * Gregorian -> Jalali.
	 *
	 * @param int $gy Gregorian year.
	 * @param int $gm Gregorian month.
	 * @param int $gd Gregorian day.
	 * @return array<int, int> [year, month, day]
	 */
	public static function to_jalali( int $gy, int $gm, int $gd ): array {
		$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );

		$gy2 = $gm > 2 ? $gy + 1 : $gy;
		$days = 355666 + 365 * $gy + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 )
			+ intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];

		$jy = -1595 + 33 * intdiv( $days, 12053 );
		$days %= 12053;

		$jy += 4 * intdiv( $days, 1461 );
		$days %= 1461;

		if ( $days > 365 ) {
			$jy += intdiv( $days - 1, 365 );
			$days = ( $days - 1 ) % 365;
		}

		if ( $days < 186 ) {
			$jm = 1 + intdiv( $days, 31 );
			$jd = 1 + ( $days % 31 );
		} else {
			$jm = 7 + intdiv( $days - 186, 30 );
			$jd = 1 + ( ( $days - 186 ) % 30 );
		}

		return array( $jy, $jm, $jd );
	}

	/**
	 * Jalali -> Gregorian.
	 *
	 * @param int $jy Jalali year.
	 * @param int $jm Jalali month.
	 * @param int $jd Jalali day.
	 * @return array<int, int> [year, month, day]
	 */
	public static function to_gregorian( int $jy, int $jm, int $jd ): array {
		// Input clamps (1-12 / 1-31) - invalid input never walks forever.
		$jm = max( 1, min( 12, $jm ) );
		$jd = max( 1, min( 31, $jd ) );

		// Jalali year N starts around Gregorian N+621 (March). Walk forward
		// from the first of January of the guessed Gregorian year until the
		// working to_jalali() matches - provably correct, O(<=460) steps.
		$guess = $jy + 621;
		$ts    = gmmktime( 0, 0, 0, 1, 1, $guess );

		for ( $i = 0; $i < 470; $i++ ) {
			$cur = self::to_jalali( (int) gmdate( 'Y', $ts ), (int) gmdate( 'n', $ts ), (int) gmdate( 'j', $ts ) );

			if ( $cur[0] === $jy && $cur[1] === $jm && $cur[2] === $jd ) {
				return array( (int) gmdate( 'Y', $ts ), (int) gmdate( 'n', $ts ), (int) gmdate( 'j', $ts ) );
			}

			$ts = strtotime( '+1 day', $ts );

			if ( false === $ts ) {
				break;
			}
		}

		// Unreachable for valid inputs - safe fallback.
		return array( $guess, 1, 1 );
	}

	/**
	 * Unix timestamp -> Jalali date parts.
	 *
	 * @param int|null $timestamp Timestamp (default now).
	 * @return array<int, int> [year, month, day]
	 */
	public static function from_timestamp( ?int $timestamp = null ): array {
		$timestamp = null === $timestamp ? time() : $timestamp;

		return self::to_jalali( (int) gmdate( 'Y', $timestamp ), (int) gmdate( 'n', $timestamp ), (int) gmdate( 'j', $timestamp ) );
	}

	/**
	 * Persian month names.
	 *
	 * @return array<int, string>
	 */
	public static function month_names(): array {
		return array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
	}

	/**
	 * Formats a timestamp as Jalali Persian date.
	 *
	 * @param int|null $timestamp Timestamp.
	 * @param bool     $with_time Include HH:MM.
	 * @return string e.g. «۵ دی ۱۴۰۴» or «۵ دی ۱۴۰۴، ۱۴:۳۰».
	 */
	public static function format( ?int $timestamp = null, bool $with_time = false ): string {
		list( $jy, $jm, $jd ) = self::from_timestamp( $timestamp );

		$months = self::month_names();
		$out    = Localization::fa_digits( (string) $jd ) . ' ' . $months[ $jm - 1 ] . ' ' . Localization::fa_digits( (string) $jy );

		if ( $with_time ) {
			$out .= '، ' . Localization::fa_digits( gmdate( 'H:i', $timestamp ?? time() ) );
		}

		return $out;
	}

	/**
	 * Formats money with Persian digits + Toman/Rial label.
	 *
	 * @param float|int $amount    Amount.
	 * @param string    $unit      toman|rial.
	 * @param bool      $grouped   Thousands separator.
	 * @return string
	 */
	public static function money( $amount, string $unit = 'toman', bool $grouped = true ): string {
		$value = (string) round( (float) $amount );

		if ( $grouped ) {
			$value = number_format( (float) $amount, 0, '.', '٬' );
		}

		$label = 'rial' === $unit ? 'ریال' : 'تومان';

		return Localization::fa_digits( $value ) . ' ' . $label;
	}
}
