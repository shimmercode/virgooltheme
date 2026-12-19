<?php
/**
 * VIRGOL Modules - Persian number-to-words (مبلغ به حروف).
 *
 * Converts integer amounts to Persian words for invoices (VGL-052).
 * Pure PHP, PHP 7.4 compatible. Example: 1545007 ->
 * «یک میلیون و پانصد و چهل و پنج هزار و هفت»
 *
 * @package VIRGOL\Modules\Support
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Persian number-to-words converter.
 */
final class PersianWords {

	/**
	 * Digit words.
	 *
	 * @var array<int, string>
	 */
	private const ONES = array( '', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه' );

	/**
	 * Ten-to-nineteen.
	 *
	 * @var array<int, string>
	 */
	private const TEENS = array( 'ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده' );

	/**
	 * Tens.
	 *
	 * @var array<int, string>
	 */
	private const TENS = array( '', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود' );

	/**
	 * Hundreds.
	 *
	 * @var array<int, string>
	 */
	private const HUNDREDS = array( '', 'صد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد' );

	/**
	 * Scale words.
	 *
	 * @var array<int, string>
	 */
	private const SCALES = array( '', ' هزار', ' میلیون', ' میلیارد', ' هزار میلیارد' );

	/**
	 * Converts an integer amount to Persian words.
	 *
	 * @param float|int $amount Amount (rounded).
	 * @param string    $unit   Unit label appended (e.g. تومان/ریال).
	 * @return string
	 */
	public static function amount( $amount, string $unit = 'تومان' ): string {
		$value = (int) round( (float) $amount );

		if ( 0 === $value ) {
			return 'صفر ' . $unit;
		}

		if ( $value < 0 ) {
			return 'منفی ' . self::amount( abs( $value ), $unit );
		}

		$chunks = array();
		$scale  = 0;

		while ( $value > 0 ) {
			$chunks[] = $value % 1000;
			$value    = intdiv( $value, 1000 );
			$scale++;
		}

		$parts = array();

		for ( $i = count( $chunks ) - 1; $i >= 0; $i-- ) {
			if ( 0 === $chunks[ $i ] ) {
				continue;
			}

			$words   = self::three_digits( $chunks[ $i ] );
			$parts[] = $words . self::SCALES[ $i ];
		}

		return implode( ' و ', $parts ) . ' ' . $unit;
	}

	/**
	 * Converts 1..999 to words.
	 *
	 * @param int $n Number 1..999.
	 * @return string
	 */
	private static function three_digits( int $n ): string {
		$parts = array();

		$h = intdiv( $n, 100 );
		$r = $n % 100;

		if ( $h > 0 ) {
			$parts[] = self::HUNDREDS[ $h ];
		}

		if ( $r >= 10 && $r < 20 ) {
			$parts[] = self::TEENS[ $r - 10 ];
		} else {
			$t = intdiv( $r, 10 );
			$o = $r % 10;

			if ( $t > 0 ) {
				$parts[] = self::TENS[ $t ];
			}

			if ( $o > 0 ) {
				$parts[] = self::ONES[ $o ];
			}
		}

		return implode( ' و ', $parts );
	}
}
