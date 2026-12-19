<?php
/**
 * VIRGOL Core - Localization manager.
 *
 * Loads the `virgol-core` text domain (official WordPress i18n API) and
 * provides the Persian-digit formatter used across VIRGOL admin pages.
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Localization;

use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Localization helpers.
 */
final class Localization {

	/**
	 * Persian digit map.
	 *
	 * @var array<string, string>
	 */
	private const FA_DIGITS = array(
		'0' => '۰',
		'1' => '۱',
		'2' => '۲',
		'3' => '۳',
		'4' => '۴',
		'5' => '۵',
		'6' => '۶',
		'7' => '۷',
		'8' => '۸',
		'9' => '۹',
	);

	/**
	 * Initializes translations (init hook).
	 */
	public function init(): void {
		load_plugin_textdomain(
			'virgol-core',
			false,
			dirname( plugin_basename( VIRGOL_CORE_FILE ) ) . '/languages'
		);
	}

	/**
	 * Converts Latin digits to Persian digits.
	 *
	 * @param string $text Input text.
	 */
	public static function fa_digits( string $text ): string {
		return strtr( $text, self::FA_DIGITS );
	}

	/**
	 * Formats an integer for admin display honoring the persian_digits
	 * setting (real effect of `dashboard.persian_digits`).
	 *
	 * @param int|string    $value    Numeric value.
	 * @param SettingsStore $settings Settings store.
	 */
	public static function display_number( $value, SettingsStore $settings ): string {
		$value = (string) $value;

		return $settings->get( 'dashboard.persian_digits' ) ? self::fa_digits( $value ) : $value;
	}
}
