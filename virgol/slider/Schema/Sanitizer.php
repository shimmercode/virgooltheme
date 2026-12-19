<?php
/**
 * VIRGOL Motion Slider - server-side sanitizer (pure).
 *
 * Single source of truth for slider config + scene/keyframe validation.
 * Consumed by the metabox save handler, the REST endpoint and the public
 * renderer, so every entry path produces the exact same normalized shape:
 *
 *   config: {autoplay:bool, interval_ms:int(1500..12000), loop:bool,
 *            pause_on_hover:bool, aspect:'16x9'|'4x3'|'1x1'|'21x9',
 *            fit:'cover'|'contain'}
 *   scene:  {image_id:int, title:string, subtitle:string, url:string,
 *            duration_ms:int(500..20000), easing:whitelist,
 *            keyframes:[{at:0..100, opacity:0..1, x:-100..100, y:-100..100,
 *                        scale:0..3}]}  (sorted by `at`, server-side)
 *
 * @package VIRGOL\MotionSlider\Schema
 */

declare( strict_types = 1 );

namespace VGL\MotionSlider\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Pure sanitizer (no WordPress state reads beyond esc/sanitize helpers).
 */
final class Sanitizer {

        /**
         * Easing whitelist (exactly four curves - anything else defaults).
         */
        public const EASINGS = array(
                'linear',
                'ease',
                'ease-in-out',
                'cubic-bezier(.4,0,.2,1)',
        );

        /**
         * Default easing applied when the incoming value is outside the whitelist.
         */
        public const DEFAULT_EASING = 'ease';

        /**
         * Aspect whitelist -> CSS aspect-ratio values.
         *
         * @var array<string, string>
         */
        public const ASPECTS = array(
                '16x9' => '16 / 9',
                '4x3'  => '4 / 3',
                '1x1'  => '1 / 1',
                '21x9' => '21 / 9',
        );

        /**
         * Default aspect when the incoming value is not whitelisted.
         */
        public const DEFAULT_ASPECT = '16x9';

        /**
         * Object-fit whitelist.
         */
        public const FITS = array( 'cover', 'contain' );

        /**
         * Clamp boundaries.
         */
        public const INTERVAL_MIN = 1500;
        public const INTERVAL_MAX = 12000;
        public const DURATION_MIN = 500;
        public const DURATION_MAX = 20000;
        public const MAX_KEYFRAMES = 24;
        public const MAX_SCENES = 30;

        /**
         * Sanitizes the slider config array.
         *
         * @param mixed $raw Raw config (array expected, anything else -> defaults).
         * @return array{autoplay:bool, interval_ms:int, loop:bool, pause_on_hover:bool, aspect:string, fit:string}
         */
        public static function sanitize_config( $raw ): array {
                $raw = is_array( $raw ) ? $raw : array();

                $aspect = isset( $raw['aspect'] ) && isset( self::ASPECTS[ (string) $raw['aspect'] ] )
                        ? (string) $raw['aspect']
                        : self::DEFAULT_ASPECT;

                $fit = isset( $raw['fit'] ) && in_array( (string) $raw['fit'], self::FITS, true )
                        ? (string) $raw['fit']
                        : 'cover';

                return array(
                        'autoplay'       => ! empty( $raw['autoplay'] ),
                        'interval_ms'    => self::clamp_int( isset( $raw['interval_ms'] ) ? (int) $raw['interval_ms'] : 5000, self::INTERVAL_MIN, self::INTERVAL_MAX ),
                        'loop'           => ! empty( $raw['loop'] ),
                        'pause_on_hover' => ! empty( $raw['pause_on_hover'] ),
                        'aspect'         => $aspect,
                        'fit'            => $fit,
                );
        }

        /**
         * Sanitizes the scenes list (drops non-array scenes + garbage keyframes).
         *
         * @param mixed $raw Raw scenes JSON-decoded value.
         * @return array<int, array<string, mixed>>
         */
        public static function sanitize_scenes( $raw ): array {
                if ( is_string( $raw ) && '' !== $raw ) {
                        $decoded = json_decode( $raw, true );
                        $raw     = is_array( $decoded ) ? $decoded : array();
                }

                if ( ! is_array( $raw ) ) {
                        return array();
                }

                $out    = array();
                $known = array( 'image_id', 'title', 'subtitle', 'url', 'duration_ms', 'easing', 'keyframes' );

                foreach ( array_values( $raw ) as $scene ) {
                        if ( ! is_array( $scene ) ) {
                                continue; // Invalid scenes are dropped entirely.
                        }

                        // Garbage arrays without any scene key (e.g. [1,2,3]) are dropped.
                        $has_known_key = false;

                        foreach ( $known as $key ) {
                                if ( array_key_exists( $key, $scene ) ) {
                                        $has_known_key = true;
                                        break;
                                }
                        }

                        if ( ! $has_known_key ) {
                                continue;
                        }

                        $out[] = self::sanitize_scene( $scene );

                        if ( count( $out ) >= self::MAX_SCENES ) {
                                break;
                        }
                }

                return $out;
        }

        /**
         * Sanitizes one scene.
         *
         * @param array<string, mixed> $scene Raw scene.
         * @return array<string, mixed>
         */
        public static function sanitize_scene( array $scene ): array {
                $image_id = absint( $scene['image_id'] ?? 0 );

                // Attachment must really be an image, otherwise the id is reset.
                if ( $image_id > 0 && function_exists( 'wp_attachment_is_image' ) && ! wp_attachment_is_image( $image_id ) ) {
                        $image_id = 0;
                }

                $easing = (string) ( $scene['easing'] ?? '' );

                if ( ! in_array( $easing, self::EASINGS, true ) ) {
                        $easing = self::DEFAULT_EASING; // Outside the whitelist -> defaulted.
                }

                return array(
                        'image_id'    => $image_id,
                        'title'       => sanitize_text_field( (string) ( $scene['title'] ?? '' ) ),
                        'subtitle'    => sanitize_text_field( (string) ( $scene['subtitle'] ?? '' ) ),
                        'url'         => esc_url_raw( (string) ( $scene['url'] ?? '' ) ),
                        'duration_ms' => self::clamp_int( isset( $scene['duration_ms'] ) ? (int) $scene['duration_ms'] : 5000, self::DURATION_MIN, self::DURATION_MAX ),
                        'easing'      => $easing,
                        'keyframes'   => self::sanitize_keyframes( $scene['keyframes'] ?? array() ),
                );
        }

        /**
         * Sanitizes + sorts one scene keyframes (invalid entries dropped).
         *
         * @param mixed $raw Raw keyframes list.
         * @return array<int, array{at:int, opacity:float, x:int, y:int, scale:float}>
         */
        public static function sanitize_keyframes( $raw ): array {
                if ( ! is_array( $raw ) ) {
                        return array();
                }

                $out = array();

                foreach ( array_values( $raw ) as $kf ) {
                        if ( ! is_array( $kf ) ) {
                                continue; // Invalid keyframes are dropped.
                        }

                        $out[] = array(
                                'at'      => self::clamp_int( isset( $kf['at'] ) ? (int) $kf['at'] : 0, 0, 100 ),
                                'opacity' => self::clamp_float( isset( $kf['opacity'] ) ? (float) $kf['opacity'] : 1.0, 0.0, 1.0 ),
                                'x'       => self::clamp_int( isset( $kf['x'] ) ? (int) $kf['x'] : 0, -100, 100 ),
                                'y'       => self::clamp_int( isset( $kf['y'] ) ? (int) $kf['y'] : 0, -100, 100 ),
                                'scale'   => self::clamp_float( isset( $kf['scale'] ) ? (float) $kf['scale'] : 1.0, 0.0, 3.0 ),
                        );

                        if ( count( $out ) >= self::MAX_KEYFRAMES ) {
                                break;
                        }
                }

                // Server-side contract: keyframes are always stored sorted by `at`.
                usort(
                        $out,
                        static function ( array $a, array $b ): int {
                                return $a['at'] <=> $b['at'];
                        }
                );

                return $out;
        }

        /**
         * Integer clamp helper.
         *
         * @param int $value Value.
         * @param int $min   Minimum.
         * @param int $max   Maximum.
         */
        public static function clamp_int( int $value, int $min, int $max ): int {
                return max( $min, min( $max, $value ) );
        }

        /**
         * Float clamp helper (2 decimals - motion precision is fine at 1/100).
         *
         * @param float $value Value.
         * @param float $min   Minimum.
         * @param float $max   Maximum.
         */
        public static function clamp_float( float $value, float $min, float $max ): float {
                $clamped = max( $min, min( $max, $value ) );

                return round( $clamped, 2 );
        }
}
