<?php
/**
 * VIRGOL Child - Storefront localization (VGL-036/037).
 *
 * Persian digit rendering for every storefront price/count the shop emits
 * through WooCommerce official filters. Bounded by an opt-out filter and
 * applied only on the storefront (no admin/REST/email side effects).
 *
 * @package VIRGOL_Child\Localization
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Localization;

defined( 'ABSPATH' ) || exit;

/**
 * Storefront Persian digits.
 */
final class StorefrontDigits {

        /**
         * Hooks the storefront digit pipeline.
         */
        public function register(): void {
                add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'digits' ), 999 );
                add_filter( 'wc_price', array( __CLASS__, 'digits' ), 999 );
                add_filter( 'woocommerce_cart_totals_order_total_html', array( __CLASS__, 'digits' ), 999 );
                add_filter( 'woocommerce_subtotal_html', array( __CLASS__, 'digits' ), 999 );
                add_filter( 'woocommerce_currency_symbol', array( __CLASS__, 'currency_symbol' ), 10, 2 );
                add_filter( 'date_i18n', array( __CLASS__, 'jalali_date' ), 10, 2 );
        }

        /**
         * Jalali (Solar Hijri) storefront dates: every Woo date display
         * (`wc_format_datetime` -> `date_i18n`) renders as «X MonthName Y»
         * using the Core Jalali service. Admin screens keep their format.
         *
         * @param string   $formatted WP formatted date string.
         * @param int|bool $timestamp Local timestamp (WP passes offset-adjusted).
         * @return string
         */
        public static function jalali_date( $formatted, $timestamp = false ) {
                if ( ! apply_filters( 'virgol/storefront/jalali_dates', true ) || is_admin() ) {
                        return $formatted;
                }

                if ( ! is_numeric( $timestamp ) || ! class_exists( 'VIRGOL\Core\Localization\Jalali' ) ) {
                        return $formatted;
                }

                try {
                        return \VIRGOL\Core\Localization\Jalali::format( (int) $timestamp );
                } catch ( \Throwable $e ) { // Never break a page on date conversion.
                        return $formatted;
                }
        }

        /**
         * Toman display contract for the Iranian storefront: Woo stores IRR,
         * prices are entered on the Toman scale, so the IRR symbol renders as
         * «تومان» (filterable for Rial-strict deployments).
         *
         * @param string $symbol   Current symbol.
         * @param string $currency Currency code.
         * @return string
         */
        public static function currency_symbol( string $symbol, string $currency ): string {
                if ( 'IRR' === $currency && apply_filters( 'virgol/storefront/toman_symbol', true ) ) {
                        return 'تومان';
                }

                return $symbol;
        }

        /**
         * Converts Latin digits to Persian digits (fa-IR storefront contract).
         *
         * Entity-aware: digits inside HTML character references (Woo emits the
         * USD symbol as `&#36;`) must NOT be converted, otherwise the entity
         * breaks (`&#۳۶;` is not a valid reference and renders as raw text).
         *
         * @param string $html Raw HTML fragment (Woo generated).
         * @return string
         */
        public static function digits( string $html ): string {

                /**
                 * Opt-out switch (e.g. bilingual storefronts).
                 *
                 * @param bool $enabled Default true.
                 */
                if ( ! apply_filters( 'virgol/storefront/persian_digits', true ) ) {
                        return $html;
                }

                $fa_map = array(
                        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
                        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
                );

                // Split on character references (CAPTURING so they survive);
                // convert only the text between them (odd indexes = entities).
                $parts = preg_split( '/(&#\d{1,7};|&#x[0-9a-fA-F]{1,6};|&[a-zA-Z][a-zA-Z0-9]{1,31};)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );

                if ( ! is_array( $parts ) ) {
                        return strtr( $html, $fa_map );
                }

                foreach ( $parts as $index => $part ) {
                        if ( 1 === ( $index % 2 ) ) {
                                continue; // Odd indexes are the captured entity references.
                        }

                        $parts[ $index ] = strtr( $part, $fa_map );
                }

                return implode( '', $parts );
        }
}
