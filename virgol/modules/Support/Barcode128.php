<?php
/**
 * VIRGOL Modules - Code128-B barcode generator (VGL-053).
 *
 * Pure-PHP Code128 subset-B encoder producing inline SVG (printable labels
 * without external libraries). Standard code set B patterns.
 *
 * @package VIRGOL\Modules\Support
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Code128 barcode.
 */
final class Barcode128 {

        /**
         * Code128-B pattern table (bars/spaces widths per symbol, index 0-106).
         * Values are the canonical NCITS 182-1990 widths.
         *
         * @var array<int, string>
         */
        private const PATTERNS = array(
                '11011001100', '11001101100', '11001100110', '10010011000', '10010001100',
                '10001001100', '10011001000', '10011000100', '10001100100', '11001001000',
                '11001000100', '11000100100', '10110011100', '10011011100', '10011001110',
                '10111001100', '10011101100', '10011100110', '11001110010', '11001011100',
                '11001001110', '11011100100', '11001110100', '11101101110', '11101001100',
                '11100101100', '11100100110', '11101100100', '11100110100', '11100110010',
                '11011011000', '11011000110', '11000110110', '10100011000', '10001011000',
                '10001000110', '10110001000', '10001101000', '10001100010', '11010001000',
                '11000101000', '11000100010', '10110111000', '10110001110', '10001101110',
                '10111011000', '10111000110', '10001110110', '11101110110', '11010001110',
                '11000101110', '11011101000', '11011100010', '11011101110', '11101011000',
                '11101000110', '11100010110', '11101101000', '11101100010', '11100011010',
                '11101111010', '11001000010', '11110001010', '10100110000', '10100001100',
                '10010110000', '10010000110', '10000101100', '10000100110', '10110010000',
                '10110000100', '10011010000', '10011000010', '10000110100', '10000110010',
                '11000010010', '11001010000', '11110111010', '11000010100', '10001111010',
                '10100111100', '10010111100', '10010011110', '10111100100', '10011110100',
                '10011110010', '11110100100', '11110010100', '11110010010', '11011011110',
                '11011110110', '11110110110', '10101111000', '10100011110', '10001011110',
                '10111101000', '10111100010', '11110101000', '11110100010', '10111011110',
                '10111101110', '11101011110', '11110101110', '11010000100', '11010010000',
                '11010011100', '11000111010',
        );

        /**
         * Renders an SVG barcode.
         *
         * @param string $text   Text (ASCII 32-127).
         * @param int    $height Bar height (px).
         * @param float  $module Module width (px).
         * @return string SVG markup (or '' for invalid input).
         */
        public static function svg( string $text, int $height = 60, float $module = 2.0 ): string {
                $sequence_runs = self::encode( $text );

                if ( null === $sequence_runs ) {
                        return '';
                }

                // Build bar runs (1=bar, 0=space).
                $runs = '';

                foreach ( $sequence_runs as $pattern ) {
                        $runs .= $pattern;
                }

                $length = strlen( $runs );
                $x      = 0.0;

                $pos   = 0;
                $bars  = '';

                while ( $pos < $length ) {
                        $char = $runs[ $pos ];
                        $run  = 1;

                        while ( $pos + $run < $length && $runs[ $pos + $run ] === $char ) {
                                $run++;
                        }

                        if ( '1' === $char ) {
                                $bars .= sprintf(
                                        '<rect x="%s" y="0" width="%s" height="%d" />',
                                        number_format( $x, 2, '.', '' ),
                                        number_format( $run * $module, 2, '.', '' ),
                                        $height
                                );
                        }

                        $x += $run * $module;
                        $pos += $run;
                }

                $total_width = number_format( $x, 2, '.', '' );

                return sprintf(
                        '<svg xmlns="http://www.w3.org/2000/svg" width="%1$s" height="%2$d" viewBox="0 0 %1$s %2$d" shape-rendering="crispEdges" class="virgol-barcode"><rect width="100%%" height="100%%" fill="#fff" /><g fill="#000">%3$s</g></svg>',
                        $total_width,
                        $height,
                        $bars
                );
        }

        /**
         * Encodes text into Code128-B symbol patterns (with quiet zone implied
         * by surrounding whitespace in the label).
         *
         * @param string $text Text.
         * @return array<int, string>|null Pattern list or null on invalid text.
         */
        public static function encode( string $text ): ?array {
                if ( '' === $text ) {
                        return null;
                }

                $length = strlen( $text );

                for ( $i = 0; $i < $length; $i++ ) {
                        $ord = ord( $text[ $i ] );

                        if ( $ord < 32 || $ord > 127 ) {
                                return null;
                        }
                }

                // Start B (104), values = ord - 32, checksum, stop (106).
                $symbols = array( 104 );
                $checksum = 104;

                for ( $i = 0; $i < $length; $i++ ) {
                        $value = ord( $text[ $i ] ) - 32;
                        $symbols[] = $value;
                        $checksum += $value * ( $i + 1 );
                }

                $symbols[] = $checksum % 103;
                $symbols[] = 106;

                $patterns = array();

                foreach ( $symbols as $symbol ) {
                        $patterns[] = self::PATTERNS[ $symbol ];
                }

                return $patterns;
        }

        /**
         * Readable text check.
         *
         * @param string $text Text.
         * @return bool
         */
        public static function is_encodable( string $text ): bool {
                return null !== self::encode( $text );
        }
}
