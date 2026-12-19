<?php
/**
 * VIRGOL Motion Slider - REST endpoints (VGL-073).
 *
 * Public read-only route: GET virgol/v1/motion/sliders/{id} returns the
 * sanitized config + scenes (same sanitizer as the metabox save path).
 * Writes happen only through the admin metabox - never through REST.
 *
 * @package VIRGOL\MotionSlider
 */

declare( strict_types = 1 );

namespace VGL\MotionSlider;

use VGL\MotionSlider\PostType\SliderCPT;

defined( 'ABSPATH' ) || exit;

/**
 * Motion slider REST API.
 */
final class REST {

        /**
         * Namespace.
         */
        public const NAMESPACE_V = 'virgol/v1';

        /**
         * CPT service.
         *
         * @var SliderCPT
         */
        private $cpt;

        /**
         * Constructor.
         *
         * @param SliderCPT|null $cpt Optional CPT service.
         */
        public function __construct( ?SliderCPT $cpt = null ) {
                $this->cpt = $cpt ?? new SliderCPT();
        }

        /**
         * Registers hooks.
         */
        public function register(): void {
                add_action( 'rest_api_init', array( $this, 'routes' ) );
        }

        /**
         * Route registration.
         */
        public function routes(): void {
                register_rest_route(
                        self::NAMESPACE_V,
                        '/motion/sliders/(?P<id>\d+)',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => '__return_true', // Public read-only GET.
                                'callback'            => array( $this, 'get_slider' ),
                                'args'                => array(
                                        'id' => array( 'validate_callback' => static function ( $param ) { return (int) $param > 0; } ),
                                ),
                        )
                );
        }

        /**
         * GET one sanitized slider document.
         *
         * @param \WP_REST_Request $request Request.
         * @return array<string, mixed>|\WP_Error 404-shaped error when missing.
         */
        public function get_slider( \WP_REST_Request $request ) {
                $doc = $this->cpt->load( (int) $request->get_param( 'id' ) );

                if ( null === $doc || empty( $doc['scenes'] ) ) {
                        return new \WP_Error(
                                'vgl_ms_not_found',
                                __( 'اسلایدر موشن یافت نشد.', 'virgol-motion-slider' ),
                                array( 'status' => 404 )
                        );
                }

                return rest_ensure_response(
                        array(
                                'slider' => array(
                                        'id'     => $doc['id'],
                                        'title'  => $doc['title'],
                                        'config' => $doc['config'],
                                        'scenes' => $doc['scenes'],
                                ),
                        )
                );
        }
}
