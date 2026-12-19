<?php
/**
 * VIRGOL Child - Frontend asset enqueue (VGL-012/015/018 consumer side).
 *
 * Enqueues, in strict order:
 *  1. `virgol-fonts`     - local Vazirmatn/Estedad @font-face (OFL fonts).
 *  2. `virgol-tokens`    - Core design tokens (registered by Core).
 *  3. `virgol-layout`    - child layout tokens (inline) + layout CSS.
 *  4. `virgol-child-base`- RTL-first component styles for VIRGOL markup.
 *
 * Conditional loading: nothing enqueues on admin, AJAX, feeds or CLI -
 * frontend only, and the component sheet is skipped on pages WoodMart
 * renders entirely without VIRGOL components (filterable).
 *
 * @package VIRGOL_Child\Design
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Design;

use VIRGOL_Child\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Child frontend assets.
 */
final class FrontendAssets {

        /**
         * Child kernel.
         *
         * @var Kernel
         */
        private Kernel $kernel;

        /**
         * Constructor.
         *
         * @param Kernel $kernel Child kernel.
         */
        public function __construct( Kernel $kernel ) {
                $this->kernel = $kernel;
        }

        /**
         * Enqueues the frontend stack.
         */
        public function enqueue(): void {
                if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
                        return;
                }

                // 1) Local fonts (child-owned; Core admin loads its own copy).
                wp_enqueue_style(
                        'virgol-fonts',
                        VIRGOL_CHILD_URL . 'assets/css/virgol-fonts.css',
                        array(),
                        (string) filemtime( VIRGOL_CHILD_DIR . 'assets/css/virgol-fonts.css' )
                );

                // 2) Core design tokens are registered by Core (wp_enqueue_scripts, 1).
                //    When Core is unavailable the page still renders - tokens fall
                //    back to the safe defaults inside the CSS files.
                if ( $this->kernel->core_available() ) {
                        try {
                                virgol()->design_system()->register_frontend_assets();
                        } catch ( \Throwable $e ) { // Isolation law.
                                return;
                        }
                }

                // 3) Layout tokens (inline) + layout stylesheet.
                $layout = $this->kernel->get( 'layout-tokens' );

                if ( null !== $layout ) {
                        $layout_file = VIRGOL_CHILD_DIR . 'assets/css/virgol-layout.css';
                        $layout_url  = VIRGOL_CHILD_URL . 'assets/css/virgol-layout.css';

                        // RTL twin handling (VGL-018): physical layout in RTL is mirrored.
                        if ( is_rtl() && is_file( VIRGOL_CHILD_DIR . 'assets/css/virgol-layout-rtl.css' ) ) {
                                $layout_url = VIRGOL_CHILD_URL . 'assets/css/virgol-layout-rtl.css';
                        }

                        wp_enqueue_style(
                                'virgol-layout',
                                $layout_url,
                                array( 'virgol-fonts', 'virgol-tokens' ),
                                is_file( $layout_file ) ? (string) filemtime( $layout_file ) : VIRGOL_CHILD_VERSION
                        );

                        if ( method_exists( $layout, 'css_root_block' ) ) {
                                wp_add_inline_style( 'virgol-layout', $layout->css_root_block() );
                        }
                }

                // 4) Storefront chrome (header/mega menu/footer identity sheet) -
                //    every storefront request renders the chrome, so it loads
                //    unconditionally before the conditional component sheet.
                $chrome_file = VIRGOL_CHILD_DIR . 'assets/css/virgol-chrome.css';
                wp_enqueue_style(
                        'virgol-chrome',
                        VIRGOL_CHILD_URL . 'assets/css/virgol-chrome.css',
                        array( 'virgol-layout' ),
                        is_file( $chrome_file ) ? (string) filemtime( $chrome_file ) : VIRGOL_CHILD_VERSION
                );

                // 5) Homepage sections - front page only (conditional loading law).
                if ( is_front_page() && is_file( VIRGOL_CHILD_DIR . 'assets/css/virgol-home.css' ) ) {
                        wp_enqueue_style(
                                'virgol-home',
                                VIRGOL_CHILD_URL . 'assets/css/virgol-home.css',
                                array( 'virgol-chrome' ),
                                (string) filemtime( VIRGOL_CHILD_DIR . 'assets/css/virgol-home.css' )
                        );
                }

                // 5b) WooCommerce storefront sheet — every Woo surface (shop archive,
                //     single product, cart, checkout, account). Conditional loading law.
                /*
                 * Register unconditionally: Elementor widgets declare this handle in
                 * get_style_depends() and must be able to resolve it on any request,
                 * including non-Woo screens. Only the enqueue below is conditional.
                 */
                if ( true ) {
                        $is_woo_page = ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
                                || ( function_exists( 'is_cart' ) && is_cart() )
                                || ( function_exists( 'is_checkout' ) && is_checkout() )
                                || ( function_exists( 'is_account_page' ) && is_account_page() );

                        /*
                         * Register whenever WooCommerce exists, enqueue only on Woo
                         * surfaces. Registering unconditionally keeps the handle
                         * resolvable for dependents (e.g. `virgol-shop` in
                         * Shop\ArchiveLayout) that may decide to load on a request
                         * where `is_woocommerce()` is not the deciding signal.
                         */
                        if ( is_file( VIRGOL_CHILD_DIR . 'assets/css/virgol-woo.css' ) ) {
                                wp_register_style(
                                        'virgol-woo',
                                        VIRGOL_CHILD_URL . 'assets/css/virgol-woo.css',
                                        array( 'virgol-chrome' ),
                                        (string) filemtime( VIRGOL_CHILD_DIR . 'assets/css/virgol-woo.css' )
                                );

                                if ( $is_woo_page ) {
                                        wp_enqueue_style( 'virgol-woo' );
                                }
                        }
                }

                // 6) Component base - only when the page actually renders VIRGOL markup.
                $need_base = $this->page_needs_base();

                if ( $need_base ) {
                        $base_file = VIRGOL_CHILD_DIR . 'assets/css/virgol-base.css';
                        $base_url  = VIRGOL_CHILD_URL . 'assets/css/virgol-base.css';

                        if ( is_rtl() && is_file( VIRGOL_CHILD_DIR . 'assets/css/virgol-base-rtl.css' ) ) {
                                $base_url = VIRGOL_CHILD_URL . 'assets/css/virgol-base-rtl.css';
                        }

                        wp_enqueue_style(
                                'virgol-child-base',
                                $base_url,
                                array( 'virgol-chrome' ),
                                is_file( $base_file ) ? (string) filemtime( $base_file ) : VIRGOL_CHILD_VERSION
                        );
                }

                // 7) Chrome runtime (drawer, countdown) + frontend runtime - footer, deferred.
                $chrome_js = VIRGOL_CHILD_DIR . 'assets/js/virgol-chrome.js';
                if ( is_file( $chrome_js ) ) {
                        wp_enqueue_script(
                                'virgol-chrome',
                                VIRGOL_CHILD_URL . 'assets/js/virgol-chrome.js',
                                array(),
                                (string) filemtime( $chrome_js ),
                                true
                        );
                }

                // Frontend runtime script (deferred by the Core pipeline pattern).
                wp_enqueue_script(
                        'virgol-child-base',
                        VIRGOL_CHILD_URL . 'assets/js/virgol-frontend.js',
                        array(),
                        is_file( VIRGOL_CHILD_DIR . 'assets/js/virgol-frontend.js' ) ? (string) filemtime( VIRGOL_CHILD_DIR . 'assets/js/virgol-frontend.js' ) : VIRGOL_CHILD_VERSION,
                        true
                );

                wp_localize_script(
                        'virgol-child-base',
                        'VirgolChild',
                        array(
                                'restRoot' => esc_url_raw( rest_url( 'virgol/v1' ) ),
                                'nonce'    => wp_create_nonce( 'wp_rest' ),
                                'rtl'      => is_rtl(),
                                'currency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
                        )
                );
        }

        /**
         * Whether the current page renders VIRGOL components needing base CSS.
         *
         * @return bool
         */
        private function page_needs_base(): bool {
                $needs = is_front_page()
                        || is_shop()
                        || is_product_taxonomy()
                        || is_product()
                        || is_cart()
                        || is_checkout()
                        || is_account_page()
                        || is_page();

                /**
                 * Filter whether the base stylesheet is needed on this request.
                 *
                 * @param bool $needs Current decision.
                 */
                return (bool) apply_filters( 'virgol/child/needs_base_css', $needs );
        }
}
