<?php
/**
 * VIRGOL Elementor - Widget registrar + category (VGL-042/043).
 *
 * Registers the VIRGOL widget category and widgets through the official
 * Elementor registration hooks (3.5+ `elementor/widgets/register`, with the
 * legacy `elementor/widgets/widgets_registered` fallback). Widgets reuse the
 * Visual Builder unified card renderer - no markup duplication.
 *
 * @package VIRGOL\Elementor\Integration
 */

declare( strict_types = 1 );

namespace VIRGOL\Elementor\Integration;

use VIRGOL\Elementor\Widgets\ProductsGrid;
use VIRGOL\Elementor\Widgets\CategoryTiles;
use VIRGOL\Elementor\Widgets\BuilderTemplate;
use VIRGOL\Elementor\Widgets\MotionSlider;
use VIRGOL\Elementor\Widgets\ProductBenefits;

defined( 'ABSPATH' ) || exit;

/**
 * Widget registrar.
 */
final class Registrar {

        /**
         * Widget classes (registered only when Elementor is loadable).
         *
         * @return array<int, string>
         */
        public static function widgets(): array {
                return array(
                        ProductsGrid::class,
                        CategoryTiles::class,
                        BuilderTemplate::class,
                        MotionSlider::class,
                        ProductBenefits::class,
                );
        }

        /**
         * Registers hooks.
         */
        public function register(): void {
                add_action( 'elementor/elements/categories_registered', array( $this, 'category' ) );
                add_action( 'elementor/widgets/register', array( $this, 'widgets_register' ) );
                add_action( 'elementor/widgets/widgets_registered', array( $this, 'widgets_register_legacy' ) );
                add_action( 'elementor/dynamic_tags/register_tags', array( $this, 'dynamic_tags' ) );
        }

        /**
         * Registers the VIRGOL category.
         *
         * @param object $elements_manager Elements manager.
         */
        public function category( object $elements_manager ): void {
                if ( ! method_exists( $elements_manager, 'add_category' ) ) {
                        return;
                }

                $elements_manager->add_category(
                        'virgol',
                        array(
                                'title' => __( 'VIRGOL', 'virgol-elementor' ),
                                'icon'  => 'eicon-cart',
                        )
                );
        }

        /**
         * Modern registration (Elementor 3.5+).
         *
         * @param object $widgets_manager Widgets manager.
         */
        public function widgets_register( object $widgets_manager ): void {
                foreach ( self::widgets() as $class ) {
                        if ( class_exists( $class ) && method_exists( $widgets_manager, 'register' ) ) {
                                $widgets_manager->register( new $class() );
                        }
                }
        }

        /**
         * Legacy registration (Elementor < 3.5).
         *
         * @param object $widgets_manager Widgets manager.
         */
        public function widgets_register_legacy( object $widgets_manager ): void {
                foreach ( self::widgets() as $class ) {
                        if ( class_exists( $class ) && method_exists( $widgets_manager, 'register_widget_type' ) ) {
                                $widgets_manager->register_widget_type( new $class() );
                        }
                }
        }

        /**
         * Dynamic tags (VGL-044).
         *
         * @param object $tags_manager Dynamic tags manager.
         */
        public function dynamic_tags( object $tags_manager ): void {
                $tag = DynamicTags::class;

                if ( ! class_exists( $tag ) || ! method_exists( $tags_manager, 'register' ) ) {
                        return;
                }

                $tags_manager->register( new $tag() );
        }
}
