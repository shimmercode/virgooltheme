<?php
/**
 * VIRGOL Visual Builder - Editor admin page (VGL-020/021/022).
 *
 * Hosts the JS editor (canvas + drag&drop + schema controls + responsive
 * preview + undo/redo). Assets load ONLY on this page (conditional law).
 *
 * @package VIRGOL\VisualBuilder\Editor
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Editor;

use VIRGOL\Core\Admin\AdminMenu;
use VIRGOL\VisualBuilder\Schema\ComponentRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Editor page.
 */
final class EditorPage {

        /**
         * Component registry.
         *
         * @var ComponentRegistry
         */
        private ComponentRegistry $registry;

        /**
         * Page hook suffix.
         *
         * @var string|null
         */
        private ?string $hook = null;

        /**
         * Constructor.
         *
         * @param ComponentRegistry $registry Registry.
         */
        public function __construct( ComponentRegistry $registry ) {
                $this->registry = $registry;
        }

        /**
         * Registers hooks.
         */
        public function register(): void {
                add_action( 'admin_menu', array( $this, 'menu' ) );
                add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
        }

        /**
         * Admin menu under the VIRGOL dashboard.
         */
        public function menu(): void {
                $parent = AdminMenu::MENU_SLUG;

                $hook   = add_submenu_page(
                        $parent,
                        __( 'Visual Builder', 'virgol-visual-builder' ),
                        __( 'Visual Builder', 'virgol-visual-builder' ),
                        'manage_options',
                        'virgol-builder',
                        array( $this, 'render' )
                );

                // add_submenu_page() returns false when the parent menu is not
                // registered yet (boot-order edge case) - never assign a bool
                // to the typed hook property (strict_types fatal guard).
                $this->hook = is_string( $hook ) ? $hook : '';
        }

        /**
         * Conditional assets (editor page only).
         *
         * @param string $hook Current page hook.
         */
        public function assets( string $hook ): void {
                if ( false === strpos( $hook, 'virgol-builder' ) ) {
                        return;
                }

                $css = VIRGOL_VB_DIR . 'assets/css/builder.css';
                $js  = VIRGOL_VB_DIR . 'assets/js/builder.js';

                wp_enqueue_style(
                        'virgol-builder',
                        VIRGOL_VB_URL . 'assets/css/builder.css',
                        array(),
                        is_file( $css ) ? (string) filemtime( $css ) : VIRGOL_VB_VERSION
                );

                wp_enqueue_script(
                        'virgol-builder',
                        VIRGOL_VB_URL . 'assets/js/builder.js',
                        array( 'wp-api-fetch' ),
                        is_file( $js ) ? (string) filemtime( $js ) : VIRGOL_VB_VERSION,
                        true
                );

                wp_localize_script(
                        'virgol-builder',
                        'VirgolBuilder',
                        array(
                                'restRoot'   => 'virgol/v1',
                                'nonce'      => wp_create_nonce( 'wp_rest' ),
                                'rtl'        => is_rtl(),
                                'tokenJson'  => function_exists( 'virgol' ) ? virgol()->design_system()->tokens_json() : '{}',
                                'breakpoints' => array( 'tablet' => 768, 'mobile' => 480 ),
                                'i18n'       => array(
                                        'library'     => __( 'Component library', 'virgol-visual-builder' ),
                                        'canvas'      => __( 'Canvas', 'virgol-visual-builder' ),
                                        'settings'    => __( 'Settings', 'virgol-visual-builder' ),
                                        'save'        => __( 'Save', 'virgol-visual-builder' ),
                                        'preview'     => __( 'Preview', 'virgol-visual-builder' ),
                                        'desktop'     => __( 'Desktop', 'virgol-visual-builder' ),
                                        'tablet'      => __( 'Tablet', 'virgol-visual-builder' ),
                                        'mobile'      => __( 'Mobile', 'virgol-visual-builder' ),
                                        'undo'        => __( 'Undo', 'virgol-visual-builder' ),
                                        'redo'        => __( 'Redo', 'virgol-visual-builder' ),
                                        'conditions'  => __( 'Display conditions', 'virgol-visual-builder' ),
                                        'title'       => __( 'Template title', 'virgol-visual-builder' ),
                                        'delete'      => __( 'Delete', 'virgol-visual-builder' ),
                                        'saved'       => __( 'Saved.', 'virgol-visual-builder' ),
                                        'error'       => __( 'Save failed.', 'virgol-visual-builder' ),
                                        'emptyCanvas' => __( 'Drag a component here', 'virgol-visual-builder' ),
                                ),
                        )
                );
        }

        /**
         * Page markup (editor mounts itself via JS).
         */
        public function render(): void {
                ?>
                <div class="wrap virgol-builder-wrap" dir="rtl">
                        <h1><?php esc_html_e( 'VIRGOL Visual Builder', 'virgol-visual-builder' ); ?></h1>
                        <div id="virgol-builder-app" class="virgol-builder-app"></div>
                </div>
                <?php
        }
}
