<?php
/**
 * VIRGOL Child - Kernel.
 *
 * Wires the child services (VGL-012/016/017/041) and announces the package
 * to Core. Every service is lazily created; a missing Core service degrades
 * to a no-op instead of a fatal (isolation law).
 *
 * @package VIRGOL_Child
 */

declare( strict_types = 1 );

namespace VIRGOL_Child;

use VIRGOL_Child\Design\FrontendAssets;
use VIRGOL_Child\Design\LayoutTokens;
use VIRGOL_Child\Localization\StorefrontDigits;
use VIRGOL_Child\Render\Chrome;
use VIRGOL_Child\Render\HeaderElements;
use VIRGOL_Child\Render\Pipeline;
use VIRGOL_Child\Shop\Filters;
use VIRGOL_Child\Shop\ProductActions;
use VIRGOL_Child\Shop\SearchSuggest;
use VIRGOL_Child\Shop\Toolbar;

defined( 'ABSPATH' ) || exit;

/**
 * Child theme kernel.
 */
final class Kernel {

        /**
         * Singleton instance.
         *
         * @var Kernel|null
         */
        private static ?Kernel $instance = null;

        /**
         * Services keyed by id.
         *
         * @var array<string, object>
         */
        private array $services = array();

        /**
         * Whether Core is reachable.
         *
         * @var bool
         */
        private bool $core_available = false;

        /**
         * Boots (or returns) the kernel once. Safe to call twice.
         */
        public static function boot(): Kernel {
                if ( null === self::$instance ) {
                        self::$instance = new self();
                }

                return self::$instance;
        }

        /**
         * Accessor used by templates (`virgol_child()`); boots lazily.
         */
        public static function instance(): ?Kernel {
                if ( null === self::$instance && did_action( 'after_setup_theme' ) ) {
                        return self::boot();
                }

                return self::$instance;
        }

        /**
         * Constructor - resolves services and hooks.
         */
        private function __construct() {
                $this->core_available = function_exists( 'virgol' ) && null !== virgol();

                $this->wire_services();
                $this->add_hooks();
                $this->announce_package();
        }

        /**
         * Wires the child services.
         */
        private function wire_services(): void {
                $this->services['layout-tokens']    = new LayoutTokens( $this );
                $this->services['frontend-assets']  = new FrontendAssets( $this );
                $this->services['render-pipeline']  = new Pipeline( $this );
                $this->services['header-elements']  = new HeaderElements( $this );
                $this->services['shop-filters']     = new Filters();
                $this->services['search-suggest']   = new SearchSuggest();
                $this->services['shop-toolbar']     = new Toolbar();
                $this->services['storefront-digits'] = new StorefrontDigits();
                $this->services['product-actions']  = new ProductActions();
                $this->services['archive-layout']   = new Shop\ArchiveLayout();
                $this->services['quick-view']       = new Shop\QuickView();
                $this->services['cart-drawer']      = new Shop\CartDrawer();
                $this->services['cart-ajax']        = new Shop\CartAjax();
                $this->services['product-page']     = new Shop\ProductPage();
        }

        /**
         * Lifecycle hooks.
         */
        private function add_hooks(): void {
                add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ), 20 );
                add_action( 'init', array( $this, 'load_textdomain' ), 5 );

                // Mega menu item fields (icon, badge, columns, featured, banner).
                \VIRGOL_Child\Render\MenuItemFields::boot();

                // Storefront chrome: mega menu location + cart fragment sync.
                add_action( 'after_setup_theme', array( $this, 'register_menu_locations' ), 20 );
                add_filter( 'woocommerce_add_to_cart_fragments', array( 'VIRGOL_Child\Render\Chrome', 'cart_fragments' ), 20 );

                // Shop AJAX engine (VGL-031/032).
                $this->get( 'shop-filters' )->register();
                $this->get( 'search-suggest' )->register();
                $this->get( 'shop-toolbar' )->register();
                $this->get( 'storefront-digits' )->register();
                $this->get( 'product-actions' )->register();
                $this->get( 'archive-layout' )->register();
                $this->get( 'cart-drawer' )->register();
                $this->get( 'cart-ajax' )->register();
                $this->get( 'product-page' )->register();

                // Render pipeline entry points (VGL-017).
                add_action( 'wp_body_open', array( $this->get( 'render-pipeline' ), 'after_body_open' ), 20 );
                add_action( 'wp_head', array( $this->get( 'render-pipeline' ), 'head_tokens' ), 2 );

                // Nav elements (VGL-041): shortcodes + fragments.
                $this->get( 'header-elements' )->register();

                /**
                 * Fires after the child theme kernel booted.
                 *
                 * @param Kernel $kernel Child kernel.
                 */
                do_action( 'virgol/child/booted', $this );
        }

        /**
         * Announces this package to the Core package registry (best effort).
         */
        private function announce_package(): void {
                if ( ! $this->core_available ) {
                        return;
                }

                try {
                        virgol()->packages()->register( 'child', VIRGOL_CHILD_VERSION );
                } catch ( \Throwable $e ) { // Never break the theme on registry issues.
                        return;
                }
        }

        /**
         * Loads the text domain (init).
         */
        public function load_textdomain(): void {
                load_theme_textdomain( 'virgol-child', VIRGOL_CHILD_DIR . 'languages' );
        }

        /**
         * Registers the VIRGOL menu locations (storefront chrome).
         */
        public function register_menu_locations(): void {
                register_nav_menu(
                        'virgol-primary',
                        __( 'منوی اصلی ویروگل (مگا منو)', 'virgol-child' )
                );
        }

        /**
         * Frontend asset enqueue (fonts + tokens + base/layout CSS).
         */
        public function enqueue_frontend(): void {
                $this->get( 'frontend-assets' )->enqueue();
        }

        /**
         * Service accessor.
         *
         * @param string $id Service id.
         */
        public function get( string $id ): ?object {
                return $this->services[ $id ] ?? null;
        }

        /**
         * Whether Core is reachable in this request.
         */
        public function core_available(): bool {
                return $this->core_available;
        }

        /**
         * Resolves the Core settings store (or null).
         */
        public function core_settings(): ?object {
                if ( ! $this->core_available ) {
                        return null;
                }

                try {
                        return virgol()->settings();
                } catch ( \Throwable $e ) {
                        return null;
                }
        }
}
