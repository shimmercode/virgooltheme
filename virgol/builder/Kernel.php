<?php
/**
 * VIRGOL Visual Builder - Kernel.
 *
 * Wires builder services and registers the builder as a toggleable VIRGOL
 * module (VGL-019). Everything downstream (product card builder, shop
 * builder, single product builder, header/footer builders) composes on the
 * same component registry + renderer.
 *
 * @package VIRGOL\VisualBuilder
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder;

use VIRGOL\VisualBuilder\Editor\EditorPage;
use VIRGOL\VisualBuilder\Editor\Rest;
use VIRGOL\VisualBuilder\Modules\BuilderModule;
use VIRGOL\VisualBuilder\PostType\Conditions;
use VIRGOL\VisualBuilder\PostType\TemplateCPT;
use VIRGOL\VisualBuilder\Product\CardBuilder;
use VIRGOL\VisualBuilder\Product\CardRenderer;
use VIRGOL\VisualBuilder\Render\Hooks;
use VIRGOL\VisualBuilder\Render\Renderer;
use VIRGOL\VisualBuilder\Schema\ComponentRegistry;
use VIRGOL\VisualBuilder\Schema\SchemaValidator;
use VIRGOL\VisualBuilder\Shop\ChromeBuilder;
use VIRGOL\VisualBuilder\Shop\ProductPageBuilder;
use VIRGOL\VisualBuilder\Shop\ShopBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Builder kernel.
 */
final class Kernel {

        /**
         * Singleton instance.
         *
         * @var Kernel|null
         */
        private static ?Kernel $instance = null;

        /**
         * Services.
         *
         * @var array<string, object>
         */
        private array $services = array();

        /**
         * Boots (or returns) the kernel once.
         */
        public static function instance(): Kernel {
                if ( null === self::$instance ) {
                        self::$instance = new self();
                }

                return self::$instance;
        }

        /**
         * Constructor.
         */
        private function __construct() {
                $this->wire_services();
                $this->add_hooks();
                $this->register_module();
        }

        /**
         * Wires services.
         */
        private function wire_services(): void {
                $this->services['registry']  = new ComponentRegistry();
                $this->services['validator'] = new SchemaValidator( $this->services['registry'] );
                $this->services['renderer']  = new Renderer( $this->services['registry'] );
                $this->services['conditions'] = new Conditions();
                $this->services['rest']      = new Rest( $this->services['registry'], $this->services['validator'], $this->services['renderer'], $this->services['conditions'] );
                $this->services['editor']    = new EditorPage( $this->services['registry'] );

                // Product Card Builder (VGL-025..027) - unified card rendering.
                $this->services['card'] = new CardRenderer();
                $this->services['card-builder'] = new CardBuilder( $this->services['card'] );

                // Shop Builder (VGL-028..030) - archive components.
                $this->services['shop'] = new ShopBuilder( $this->services['card'] );

                // Single Product Builder (VGL-033..036).
                $this->services['product-page'] = new ProductPageBuilder( $this->services['card'] );

                // Header/Footer/Mega Menu Builder (VGL-037..041).
                $this->services['chrome'] = new ChromeBuilder();
        }

        /**
         * Lifecycle hooks.
         */
        private function add_hooks(): void {
                TemplateCPT::init_hooks();

                // Register product components into the builder registry.
                add_action(
                        'virgol/builder/register_components',
                        function ( ComponentRegistry $registry ): void {
                                $this->services['card-builder']->register_components( $registry );
                                $this->services['shop']->register_components( $registry );
                                $this->services['product-page']->register_components( $registry );
                                $this->services['chrome']->register_components( $registry );
                        },
                        10
                );

                // Boot the registry AFTER the listener above is attached (order law).
                $this->services['registry']->boot();

                $this->services['rest']->register();
                $this->services['editor']->register();
                $this->services['conditions']->register();
                $this->services['renderer']->register();
                $this->services['hooks'] = new Hooks( $this->services['conditions'], $this->services['renderer'] );
                $this->services['hooks']->register();

                // Card stylesheet on the frontend (conditional inside).
                add_action( 'wp_enqueue_scripts', array( $this->services['card'], 'enqueue_assets' ), 31 );
                add_action( 'wp_enqueue_scripts', array( $this->services['product-page'], 'enqueue_assets' ), 32 );
                add_action( 'wp_enqueue_scripts', array( $this->services['chrome'], 'enqueue_assets' ), 33 );
        }

        /**
         * Registers the builder module in the Core module registry (independent
         * activation/deactivation per the isolation law).
         */
        private function register_module(): void {
                if ( ! function_exists( 'virgol' ) ) {
                        return;
                }

                try {
                        virgol()->packages()->register( 'visual-builder', VIRGOL_VB_VERSION );
                        virgol()->modules()->register( new BuilderModule( $this ) );
                } catch ( \Throwable $e ) { // Core absent/broken - keep builder standalone.
                        return;
                }
        }

        /**
         * Service accessor.
         *
         * @param string $id Service id.
         */
        public function get( string $id ): ?object {
                return $this->services[ $id ] ?? null;
        }
}
