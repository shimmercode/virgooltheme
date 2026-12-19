<?php
/**
 * VIRGOL Visual Builder - Product Card renderer (VGL-025/026/027).
 *
 * THE unified product card renderer: one HTML contract used by the shop
 * loop, the `product-grid` builder component, AJAX responses and the
 * Elementor widgets. Reads WooCommerce through official CRUD APIs only
 * (wc_get_product, product getters, wc_get_price_html) - HPOS safe.
 *
 * @package VIRGOL\VisualBuilder\Product
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Product;

defined( 'ABSPATH' ) || exit;

/**
 * Unified product card renderer.
 */
final class CardRenderer {

        /**
         * Card presets (VGL-027): style bundles applied over the token system.
         *
         * @var array<string, array<string, mixed>>
         */
        public const PRESETS = array(
                'default' => array(
                        'show_image'       => true,
                        'show_title'       => true,
                        'show_price'       => true,
                        'show_badge'       => true,
                        'show_rating'      => true,
                        'show_stock'       => false,
                        'show_add_to_cart' => true,
                        'hover_effect'     => 'lift',
                ),
                'minimal' => array(
                        'show_image'       => true,
                        'show_title'       => true,
                        'show_price'       => true,
                        'show_badge'       => false,
                        'show_rating'      => false,
                        'show_stock'       => false,
                        'show_add_to_cart' => false,
                        'hover_effect'     => 'zoom',
                ),
                'bold'    => array(
                        'show_image'       => true,
                        'show_title'       => true,
                        'show_price'       => true,
                        'show_badge'       => true,
                        'show_rating'      => true,
                        'show_stock'       => true,
                        'show_add_to_cart' => true,
                        'hover_effect'     => 'lift',
                ),
                'wide'    => array(
                        'show_image'       => true,
                        'show_title'       => true,
                        'show_price'       => true,
                        'show_badge'       => true,
                        'show_rating'      => false,
                        'show_stock'       => false,
                        'show_add_to_cart' => true,
                        'hover_effect'     => 'reveal-cart',
                ),
        );

        /**
         * Hover effects.
         *
         * @var array<int, string>
         */
        public const HOVER_EFFECTS = array( 'none', 'lift', 'zoom', 'reveal-cart' );

        /**
         * Renders one product card.
         *
         * $args keys (subset of PRESETS + preset + css_class).
         *
         * @param \WC_Product|null      $product Product (official WC object).
         * @param array<string, mixed>|null $args  Card options.
         */
        public function render( $product, ?array $args = null ): string {
                if ( ! $product || ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
                        return '';
                }

                $args   = $this->resolve_args( $args );
                $pid    = (int) $product->get_id();
                $cls    = 'virgol-product-card virgol-card--' . sanitize_key( (string) ( $args['preset'] ?? 'default' ) );

                if ( 'list' === ( $args['layout'] ?? 'grid' ) ) {
                        $cls .= ' virgol-card--list';
                }

                if ( ! empty( $args['hover_effect'] ) && 'none' !== $args['hover_effect'] ) {
                        $cls .= ' virgol-hover--' . sanitize_key( (string) $args['hover_effect'] );
                }

                if ( ! empty( $args['css_class'] ) ) {
                        $cls .= ' ' . sanitize_html_class( (string) $args['css_class'] );
                }

                $out  = '<article class="' . esc_attr( $cls ) . '" data-product-id="' . esc_attr( (string) $pid ) . '">';

                if ( ! empty( $args['show_image'] ) ) {
                        $out .= $this->render_image( $product, $args );
                }

                if ( ! empty( $args['show_badge'] ) ) {
                        $out .= $this->render_badge( $product );
                }

                $out .= '<div class="virgol-card-body">';

                if ( ! empty( $args['show_title'] ) ) {
                        $out .= $this->render_title( $product );
                }

                if ( ! empty( $args['show_rating'] ) ) {
                        $out .= $this->render_rating( $product );
                }

                if ( ! empty( $args['show_price'] ) ) {
                        $out .= $this->render_price( $product );
                }

                if ( ! empty( $args['show_stock'] ) ) {
                        $out .= $this->render_stock( $product );
                }

                if ( ! empty( $args['show_add_to_cart'] ) ) {
                        $out .= $this->render_add_to_cart( $product );
                }

                $out .= '</div></article>';

                /**
                 * Filter a rendered product card.
                 *
                 * @param string          $out     Card HTML.
                 * @param \WC_Product     $product Product.
                 * @param array<string,mixed> $args Card options.
                 */
                return (string) apply_filters( 'virgol/builder/product_card', $out, $product, $args );
        }

        /**
         * Renders a list of cards (loop helper).
         *
         * @param array<int, \WC_Product>  $products Products.
         * @param array<string, mixed>|null $args    Card options.
         * @param string                    $grid_class Grid CSS class.
         */
        public function render_list( array $products, ?array $args = null, string $grid_class = 'virgol-grid virgol-grid--4' ): string {
                if ( empty( $products ) ) {
                        return '';
                }

                $layout = ( ( $args ?? array() )['layout'] ?? 'grid' ) === 'list' ? 'list' : 'grid';

                $out = '<div class="' . esc_attr( $grid_class ) . ' virgol-layout--' . $layout . '">';

                foreach ( $products as $product ) {
                        $card = $this->render( $product, $args );

                        if ( '' === $card ) {
                                continue;
                        }

                        $out .= '<div class="virgol-grid-item">' . $card . '</div>';
                }

                $out .= '</div>';

                return $out;
        }

        /**
         * Resolves args: preset defaults + explicit overrides (validated).
         *
         * @param array<string, mixed>|null $args Raw args.
         * @return array<string, mixed>
         */
        public function resolve_args( ?array $args ): array {
                $preset_id = (string) ( $args['preset'] ?? 'default' );
                $preset    = self::PRESETS[ $preset_id ] ?? self::PRESETS['default'];
                $out       = $preset;
                $out['preset'] = isset( self::PRESETS[ $preset_id ] ) ? $preset_id : 'default';

                // Boolean flags override the preset.
                foreach ( array( 'show_image', 'show_title', 'show_price', 'show_badge', 'show_rating', 'show_stock', 'show_add_to_cart' ) as $flag ) {
                        if ( isset( $args[ $flag ] ) ) {
                                $out[ $flag ] = (bool) $args[ $flag ];
                        }
                }

                // Hover effect whitelist.
                if ( isset( $args['hover_effect'] ) && in_array( $args['hover_effect'], self::HOVER_EFFECTS, true ) ) {
                        $out['hover_effect'] = $args['hover_effect'];
                }

                // Layout mode: grid (default) or list (horizontal, VGL-030).
                $out['layout'] = ( isset( $args['layout'] ) && 'list' === $args['layout'] ) ? 'list' : 'grid';

                if ( isset( $args['image_size'] ) ) {
                        $out['image_size'] = (string) $args['image_size'];
                }

                return $out;
        }

        /**
         * Image block with badge anchoring.
         *
         * @param object               $product Product.
         * @param array<string, mixed> $args    Args.
         */
        private function render_image( object $product, array $args ): string {
                $size  = (string) ( $args['image_size'] ?? 'woocommerce_thumbnail' );
                $thumb = method_exists( $product, 'get_image' ) ? (string) $product->get_image( $size ) : '';
                $link  = (string) ( method_exists( $product, 'get_permalink' ) ? $product->get_permalink() : '' );

                $html = '<a class="virgol-card-media" href="' . esc_url( $link ) . '">';

                if ( '' !== $thumb ) {
                        $html .= $thumb; // get_image() output is already escaped by WooCommerce.
                } else {
                        $html .= '<span class="virgol-card-media--empty" aria-hidden="true"></span>';
                }

                $html .= '</a>';

                return $html;
        }

        /**
         * Discount badge (percent computed from real prices).
         *
         * @param object $product Product.
         */
        private function render_badge( object $product ): string {
                if ( ! method_exists( $product, 'is_on_sale' ) || ! $product->is_on_sale() ) {
                        return '';
                }

                $regular = (float) ( method_exists( $product, 'get_regular_price' ) ? (float) $product->get_regular_price() : 0 );
                $sale    = (float) ( method_exists( $product, 'get_sale_price' ) ? (float) $product->get_sale_price() : 0 );

                if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
                        return '';
                }

                $percent = (int) round( ( $regular - $sale ) / $regular * 100 );

                if ( $percent < 1 ) {
                        return '';
                }

                return sprintf(
                        '<span class="virgol-badge virgol-badge--discount virgol-card-badge">%s</span>',
                        esc_html( virgol_fa_percent( $percent ) )
                );
        }

        /**
         * Title.
         *
         * @param object $product Product.
         */
        private function render_title( object $product ): string {
                $title = (string) ( method_exists( $product, 'get_name' ) ? $product->get_name() : '' );
                $link  = (string) ( method_exists( $product, 'get_permalink' ) ? $product->get_permalink() : '' );

                return sprintf(
                        '<h3 class="virgol-card-title"><a href="%1$s">%2$s</a></h3>',
                        esc_url( $link ),
                        esc_html( $title )
                );
        }

        /**
         * Rating stars (WooCommerce rating data).
         *
         * @param object $product Product.
         */
        private function render_rating( object $product ): string {
                if ( ! method_exists( $product, 'get_average_rating' ) ) {
                        return '';
                }

                $avg = (float) $product->get_average_rating();

                if ( $avg <= 0 ) {
                        return '';
                }

                $count = method_exists( $product, 'get_review_count' ) ? (int) $product->get_review_count() : 0;

                return sprintf(
                        '<div class="virgol-card-rating" title="%s"><span class="virgol-card-rating__score">%s</span><span class="virgol-card-rating__count">%s</span></div>',
                        esc_attr( virgol_fa_number( sprintf( '%.1f', $avg ) ) ),
                        esc_html( virgol_fa_number( sprintf( '%.1f', $avg ) ) ),
                        esc_html( virgol_fa_number( (string) $count ) . ' نظر' )
                );
        }

        /**
         * Price (official product API).
         *
         * @param object $product Product.
         */
        private function render_price( object $product ): string {
                $price = method_exists( $product, 'get_price_html' ) ? (string) $product->get_price_html() : '';

                if ( '' === $price ) {
                        return '<div class="virgol-card-price"><span class="virgol-card-price__value">' . esc_html__( 'ناموجود', 'virgol-visual-builder' ) . '</span></div>';
                }

                return '<div class="virgol-card-price">' . wp_kses_post( $price ) . '</div>';
        }

        /**
         * Stock line.
         *
         * @param object $product Product.
         */
        private function render_stock( object $product ): string {
                $in_stock = method_exists( $product, 'is_in_stock' ) ? (bool) $product->is_in_stock() : true;

                if ( $in_stock ) {
                        $qty = method_exists( $product, 'get_stock_quantity' ) ? (int) $product->get_stock_quantity() : 0;
                        $label = $qty > 0 ? sprintf( '%s عدد موجود', virgol_fa_number( (string) $qty ) ) : __( 'موجود در انبار', 'virgol-visual-builder' );

                        return sprintf(
                                '<div class="virgol-card-stock virgol-card-stock--in"><span class="virgol-badge virgol-badge--success">%s</span></div>',
                                esc_html( $label )
                        );
                }

                return sprintf(
                        '<div class="virgol-card-stock virgol-card-stock--out"><span class="virgol-badge virgol-badge--soft">%s</span></div>',
                        esc_html__( 'ناموجود', 'virgol-visual-builder' )
                );
        }

        /**
         * Add-to-cart button (official WC urls/text).
         *
         * @param object $product Product.
         */
        private function render_add_to_cart( object $product ): string {
                if ( ! function_exists( 'wc_get_cart_url' ) ) {
                        return '';
                }

                $purchasable = method_exists( $product, 'is_purchasable' ) ? (bool) $product->is_purchasable() : false;
                $in_stock    = method_exists( $product, 'is_in_stock' ) ? (bool) $product->is_in_stock() : true;

                if ( ! $purchasable || ! $in_stock ) {
                        $link = (string) $product->get_permalink();

                        return sprintf(
                                '<a class="virgol-btn virgol-btn--outline virgol-card-cart" href="%1$s">%2$s</a>',
                                esc_url( $link ),
                                esc_html__( 'مشاهده محصول', 'virgol-visual-builder' )
                        );
                }

                $type  = method_exists( $product, 'get_type' ) ? (string) $product->get_type() : 'simple';
                $url   = $type === 'simple' ? (string) ( method_exists( $product, 'add_to_cart_url' ) ? $product->add_to_cart_url() : '' ) : (string) $product->get_permalink();
                $text  = $type === 'variable' ? __( 'انتخاب گزینه‌ها', 'virgol-visual-builder' ) : __( 'افزودن به سبد', 'virgol-visual-builder' );
                $cls   = 'virgol-btn virgol-btn--primary virgol-card-cart';

                if ( $type === 'simple' ) {
                        $cls .= ' add_to_cart_button ajax_add_to_cart';
                }

                return sprintf(
                        '<a class="%1$s" href="%2$s" data-product_id="%3$s">%4$s</a>',
                        esc_attr( $cls ),
                        esc_url( $url ),
                        esc_attr( (string) $product->get_id() ),
                        esc_html( $text )
                );
        }

        /**
         * Registers the frontend card stylesheet (conditional).
         */
        public function enqueue_assets(): void {
                $file = VIRGOL_VB_DIR . 'assets/css/product-card.css';

                if ( ! is_file( $file ) ) {
                        return;
                }

                wp_enqueue_style(
                        'virgol-product-card',
                        VIRGOL_VB_URL . 'assets/css/product-card.css',
                        array( 'virgol-builder-front', 'virgol-layout' ),
                        (string) filemtime( $file )
                );
        }
}
