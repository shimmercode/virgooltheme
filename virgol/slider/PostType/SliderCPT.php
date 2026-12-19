<?php
/**
 * VIRGOL Motion Slider - virgol_slider CPT (VGL-073).
 *
 * Slider config + scenes live in two post meta keys (`_vgl_ms_config`,
 * `_vgl_ms_scenes` JSON). Sliders never enter public permalinks; they are
 * rendered only through the shortcode / Elementor widget.
 *
 * @package VIRGOL\MotionSlider\PostType
 */

declare( strict_types = 1 );

namespace VGL\MotionSlider\PostType;

use VGL\MotionSlider\Schema\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Slider custom post type + document load/save.
 */
final class SliderCPT {

        /**
         * Post type slug.
         */
        public const SLUG = 'virgol_slider';

        /**
         * Config meta key.
         */
        public const META_CONFIG = '_vgl_ms_config';

        /**
         * Scenes meta key (JSON list).
         */
        public const META_SCENES = '_vgl_ms_scenes';

        /**
         * Registers the CPT.
         */
        public function register(): void {
                register_post_type(
                        self::SLUG,
                        array(
                                'labels'          => array(
                                        'name'          => __( 'اسلایدرهای موشن', 'virgol-motion-slider' ),
                                        'singular_name' => __( 'اسلایدر موشن', 'virgol-motion-slider' ),
                                        'add_new_item'  => __( 'افزودن اسلایدر موشن', 'virgol-motion-slider' ),
                                        'edit_item'     => __( 'ویرایش اسلایدر موشن', 'virgol-motion-slider' ),
                                        'menu_name'     => __( 'اسلایدر موشن', 'virgol-motion-slider' ),
                                ),
                                'public'          => false,
                                'show_ui'         => true,
                                'show_in_menu'    => true, // Top-level menu: «اسلایدر موشن» (Persian label).
                                'menu_icon'       => 'dashicons-images-alt2',
                                'menu_position'   => 56,
                                'capability_type' => 'page',
                                'map_meta_cap'    => true,
                                'supports'        => array( 'title' ),
                                'rewrite'         => false,
                                'query_var'       => false,
                                'delete_with_user' => false,
                        )
                );
        }

        /**
         * Persists sanitized config + scenes for a slider.
         *
         * @param int                  $id     Slider post id.
         * @param mixed                $config Raw config (sanitized before write).
         * @param mixed                $scenes Raw scenes (sanitized before write).
         * @return bool True when both meta rows were written.
         */
        public function save_document( int $id, $config, $scenes ): bool {
                if ( $id < 1 || self::SLUG !== get_post_type( $id ) ) {
                        return false;
                }

                $clean_config = Sanitizer::sanitize_config( $config );
                $clean_scenes = Sanitizer::sanitize_scenes( $scenes );

                // JSON_UNESCAPED_UNICODE is REQUIRED: WP core wp_unslash()es meta
                // values on write, which strips the backslash of every \uXXXX
                // escape and corrupts Persian scene text. Literal UTF-8
                // contains no backslashes and survives the pipeline intact.
                update_post_meta( $id, self::META_CONFIG, wp_json_encode( $clean_config, JSON_UNESCAPED_UNICODE ) );
                update_post_meta( $id, self::META_SCENES, wp_json_encode( $clean_scenes, JSON_UNESCAPED_UNICODE ) );

                return true;
        }

        /**
         * Loads a slider document (already sanitized).
         *
         * @param int $id Slider post id.
         * @return array<string, mixed>|null Null when the slider is missing.
         */
        public function load( int $id ): ?array {
                $post = get_post( $id );

                if ( ! $post || self::SLUG !== get_post_type( $id ) ) {
                        return null;
                }

                // Storage contract: the admin editor persists JSON strings while
                // programmatic writers (REST clients, demo importer) may pass PHP
                // arrays. Accept both; the sanitizer remains the single gate.
                $config_raw = get_post_meta( $id, self::META_CONFIG, true );
                $scenes_raw = get_post_meta( $id, self::META_SCENES, true );

                if ( is_string( $config_raw ) ) {
                        $config_raw = json_decode( $config_raw, true );
                }

                if ( is_string( $scenes_raw ) ) {
                        $scenes_raw = json_decode( $scenes_raw, true );
                }

                $config = Sanitizer::sanitize_config( is_array( $config_raw ) ? $config_raw : array() );
                $scenes = Sanitizer::sanitize_scenes( is_array( $scenes_raw ) ? $scenes_raw : array() );

                return array(
                        'id'     => $id,
                        'title'  => (string) $post->post_title,
                        'config' => $config,
                        'scenes' => $scenes,
                );
        }

        /**
         * Slider titles for the Elementor widget selector.
         *
         * @return array<int, array<string, mixed>>
         */
        public function list_sliders(): array {
                $query = new \WP_Query(
                        array(
                                'post_type'      => self::SLUG,
                                'post_status'    => 'publish',
                                'posts_per_page' => 100,
                                'orderby'        => 'title',
                                'order'          => 'ASC',
                                'no_found_rows'  => true,
                        )
                );

                $out = array();

                foreach ( $query->posts as $post ) {
                        $out[] = array(
                                'id'    => (int) $post->ID,
                                'title' => (string) $post->post_title,
                        );
                }

                return $out;
        }

        /**
         * Registers hooks.
         */
        public static function init_hooks(): void {
                add_action( 'init', array( self::class, 'register_cpt' ) );
        }

        /**
         * init callback registering the CPT.
         */
        public static function register_cpt(): void {
                ( new self() )->register();
        }
}
