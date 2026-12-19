<?php
/**
 * VIRGOL Child - Frontend render pipeline (VGL-017).
 *
 * The bridge between Core services and the WoodMart template flow:
 * - emits the layout token block into <head> before any stylesheet (CLS guard),
 * - exposes named slots rendered through documented WoodMart/WP actions,
 * - maps CSS variables onto WoodMart style variables so both design systems
 *   stay in sync without touching the parent theme,
 * - provides `slot()`/`render()` helpers used by VIRGOL templates.
 *
 * @package VIRGOL_Child\Render
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Render;

use VIRGOL_Child\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Render pipeline.
 */
final class Pipeline {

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
         * Emits layout tokens at the very start of <head> (wp_head, priority 2).
         */
        public function head_tokens(): void {
                $layout = $this->kernel->get( 'layout-tokens' );

                if ( null === $layout ) {
                        return;
                }

                // phpcs:ignore WordPress.Security.EscapeOutput -- static CSS token block.
                echo '<style id="virgol-layout-tokens">' . $layout->css_root_block() . "</style>\n";
        }

        /**
         * Body open hook: announces the render pipeline to markup consumers.
         */
        public function after_body_open(): void {
                /**
                 * Fires right after <body> opens (mirrors woodmart_after_body_open).
                 */
                do_action( 'virgol/child/after_body_open' );
        }

        /**
         * Renders a named slot - the child pipeline contract used by templates,
         * the Visual Builder and the Elementor widgets.
         *
         * Slot resolution order:
         *  1. callback registered via `register_slot()`,
         *  2. template part `template-parts/slots/{$id}.php`,
         *  3. nothing (empty string).
         *
         * @param string              $id      Slot id (kebab-case).
         * @param array<string,mixed> $context Context passed to the slot.
         */
        public function slot( string $id, array $context = array() ): string {
                $slots = $this->slots();
                $out   = '';

                if ( isset( $slots[ $id ] ) && is_callable( $slots[ $id ] ) ) {
                        ob_start();
                        $returned = call_user_func( $slots[ $id ], $context );
                        $buffered = (string) ob_get_clean();

                        // Slot renderers may either echo or return - accept both.
                        $out = ( '' !== $buffered ) ? $buffered : (string) $returned;
                } elseif ( locate_template( "template-parts/slots/{$id}.php" ) ) {
                        ob_start();
                        set_query_var( 'virgol_slot_context', $context );
                        get_template_part( "template-parts/slots/{$id}" );
                        $out = (string) ob_get_clean();
                }

                /**
                 * Filter the rendered slot output.
                 *
                 * @param string $out     Rendered HTML.
                 * @param string $id      Slot id.
                 * @param array<string,mixed> $context Context.
                 */
                return (string) apply_filters( 'virgol/child/slot', $out, $id, $context );
        }

        /**
         * Echoes a slot (safe wrapper for templates).
         *
         * @param string              $id      Slot id.
         * @param array<string,mixed> $context Context.
         */
        public function render( string $id, array $context = array() ): void {
                echo $this->slot( $id, $context ); // phpcs:ignore WordPress.Security.EscapeOutput -- slot renderers escape their own output.
        }

        /**
         * Registered slot callbacks.
         *
         * @return array<string, callable>
         */
        public function slots(): array {
                $kernel = $this->kernel;

                $slots = array(
                        'header.elements' => static function () use ( $kernel ): string {
                                $elements = $kernel->get( 'header-elements' );

                                return ( null !== $elements ) ? $elements->render_elements() : '';
                        },
                        'footer.payment'  => function (): string {
                                return $this->footer_payment_icons();
                        },
                );

                /**
                 * Filter the slot registry.
                 *
                 * @param array<string, callable> $slots Slot id => renderer.
                 */
                return (array) apply_filters( 'virgol/child/slots', $slots );
        }

        /**
         * WoodMart variable bridge: mirrors VIRGOL tokens onto the WoodMart
         * style variables (official CSS contract, no parent file changes).
         *
         * @return string Inline CSS block.
         */
        public function woodmart_bridge(): string {
                $layout = $this->kernel->get( 'layout-tokens' );

                if ( null === $layout ) {
                        return '';
                }

                return ".wd-layout-container{max-width:var(--vgl-layout-container,1280px);margin-inline:auto;padding-inline:var(--vgl-layout-gutter,16px)}";
        }

        /**
         * Footer payment icons slot (real, filterable markup).
         *
         * @return string
         */
        private function footer_payment_icons(): string {
                $icons = (array) apply_filters(
                        'virgol/child/payment_icons',
                        array(
                                'saman'     => __( 'Saman Bank Gateway', 'virgol-child' ),
                                'mellat'    => __( 'Mellat Bank Gateway', 'virgol-child' ),
                                'zarinpal'  => __( 'ZarinPal', 'virgol-child' ),
                                'idpay'     => __( 'IDPay', 'virgol-child' ),
                                'cod'       => __( 'Pay on delivery', 'virgol-child' ),
                        )
                );

                if ( empty( $icons ) ) {
                        return '';
                }

                $items = '';

                foreach ( $icons as $key => $label ) {
                        $items .= sprintf(
                                '<li class="virgol-payment-icon" title="%1$s"><span class="virgol-payment-icon__label">%2$s</span></li>',
                                esc_attr( (string) $label ),
                                esc_html( (string) $label )
                        );
                }

                return '<ul class="virgol-payment-icons">' . $items . '</ul>';
        }
}
