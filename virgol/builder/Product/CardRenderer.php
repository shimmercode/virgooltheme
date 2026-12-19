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

                if ( 'overlay' === ( $args['layout'] ?? 'grid' ) ) {
                        $cls .= ' virgol-card--overlay';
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

                if ( ! empty( $args['show_discount'] ) ) {
                        $out .= $this->render_discount( $product );
                }

                if ( ! empty( $args['show_swatches'] ) ) {
                        $out .= $this->render_swatches( $product );
                }

                if ( ! empty( $args['show_stock'] ) ) {
                        $out .= $this->render_stock( $product );
                }

                if ( ! empty( $args['show_add_to_cart'] ) ) {
                        $out .= $this->render_add_to_cart( $product );
                }

                $out .= '</div>';

                $actions = '';
                if ( ! empty( $args['show_quick_view'] ) ) {
                        $actions .= $this->render_quick_view( $product );
                }
                if ( ! empty( $args['show_wishlist'] ) ) {
                        $actions .= $this->render_wishlist( $product );
                }
                if ( ! empty( $args['show_compare'] ) ) {
                        $actions .= $this->render_compare( $product );
                }

                if ( '' !== $actions ) {
                        $out .= '<div class="virgol-card-actions" data-product-id="' . esc_attr( (string) $pid ) . '">' . $actions . '</div>';
                }

                $out .= '</article>';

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

                // Global defaults from the settings screen (Core), then the preset
                // bundle, then explicit per-instance arguments.
                $globals = class_exists( '\\VIRGOL\\Core\\Commerce\\CardSettings' )
                        ? \VIRGOL\Core\Commerce\CardSettings::defaults()
                        : array();

                $out = array_merge( $globals, $preset );
                $out['preset'] = isset( self::PRESETS[ $preset_id ] ) ? $preset_id : 'default';

                // Boolean flags override the preset.
                foreach ( array( 'show_image', 'show_hover_image', 'show_title', 'show_price', 'show_discount', 'show_badge', 'show_rating', 'show_stock', 'show_swatches', 'show_quick_view', 'show_wishlist', 'show_compare', 'show_add_to_cart' ) as $flag ) {
                        if ( isset( $args[ $flag ] ) ) {
                                $out[ $flag ] = (bool) $args[ $flag ];
                        }
                }

                /*
                 * A registered compare integration implies the control should show.
                 * Explicit per-instance arguments still win, so a merchant can keep
                 * the button off on a specific grid.
                 */
                if ( ! isset( $args['show_compare'] )
                        && true === apply_filters( 'virgol/card/compare_enabled', false, null ) ) {
                        $out['show_compare'] = true;
                }

                // Hover effect whitelist.
                if ( isset( $args['hover_effect'] ) && in_array( $args['hover_effect'], self::HOVER_EFFECTS, true ) ) {
                        $out['hover_effect'] = $args['hover_effect'];
                }

                // Layout mode: grid (default) or list (horizontal, VGL-030).
                if ( isset( $args['layout'] ) && in_array( $args['layout'], array( 'grid', 'list', 'overlay' ), true ) ) {
                        $out['layout'] = (string) $args['layout'];
                } else {
                        $out['layout'] = in_array( $out['layout'] ?? 'grid', array( 'grid', 'list', 'overlay' ), true )
                                ? (string) $out['layout']
                                : 'grid';
                }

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

                $hover = '';

                if ( ! empty( $args['show_hover_image'] ) && method_exists( $product, 'get_gallery_image_ids' ) ) {
                        $gallery = array_values( array_filter( array_map( 'absint', (array) $product->get_gallery_image_ids() ) ) );

                        if ( $gallery ) {
                                $hover = (string) wp_get_attachment_image( $gallery[0], $size, false, array( 'class' => 'virgol-card-media__hover', 'loading' => 'lazy', 'alt' => '' ) );
                        }
                }

                $html = '<a class="virgol-card-media' . ( '' !== $hover ? ' virgol-card-media--has-hover' : '' ) . '" href="' . esc_url( $link ) . '">';

                if ( '' !== $thumb ) {
                        $html .= $thumb; // get_image() output is already escaped by WooCommerce.
                } else {
                        $html .= '<span class="virgol-card-media--empty" aria-hidden="true"></span>';
                }

                if ( '' !== $hover ) {
                        $html .= $hover;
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
                $badges = '';

                $discount = $this->discount_percent( $product );

                if ( $discount > 0 ) {
                        $badges .= sprintf(
                                '<span class="virgol-badge virgol-badge--discount virgol-card-badge">%s</span>',
                                esc_html( virgol_fa_percent( $discount ) )
                        );
                }

                /*
                 * "New" and "Hot" are derived from real WooCommerce fields — the
                 * publication date and the sales counter — never from a random or
                 * hard-coded flag. A product that cannot report those fields simply
                 * gets no badge.
                 */
                if ( $this->is_new( $product ) ) {
                        $badges .= '<span class="virgol-badge virgol-badge--new virgol-card-badge">' . esc_html__( 'جدید', 'virgol-visual-builder' ) . '</span>';
                }

                if ( $this->is_hot( $product ) ) {
                        $badges .= '<span class="virgol-badge virgol-badge--hot virgol-card-badge">' . esc_html__( 'پرفروش', 'virgol-visual-builder' ) . '</span>';
                }

                return '' === $badges ? '' : '<div class="virgol-card-badges">' . $badges . '</div>';
        }

        /**
         * Discount percentage from the product's own prices (0 when there is none).
         *
         * @param object $product Product.
         */
        private function discount_percent( object $product ): int {
                if ( ! method_exists( $product, 'is_on_sale' ) || ! $product->is_on_sale() ) {
                        return 0;
                }

                $regular = method_exists( $product, 'get_regular_price' ) ? (float) $product->get_regular_price() : 0.0;
                $sale    = method_exists( $product, 'get_sale_price' ) ? (float) $product->get_sale_price() : 0.0;

                if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
                        return 0;
                }

                $percent = (int) round( ( $regular - $sale ) / $regular * 100 );

                return $percent >= 1 ? $percent : 0;
        }

        /**
         * Whether the product counts as new, from its WooCommerce creation date.
         *
         * @param object $product Product.
         */
        private function is_new( object $product ): bool {
                if ( ! method_exists( $product, 'get_date_created' ) ) {
                        return false;
                }

                $created = $product->get_date_created();

                if ( ! is_object( $created ) || ! method_exists( $created, 'getTimestamp' ) ) {
                        return false;
                }

                /**
                 * Window, in days, during which a freshly published product is "new".
                 *
                 * @param int    $days    Default 30.
                 * @param object $product Product.
                 */
                $days = (int) apply_filters( 'virgol/card/new_badge_days', 30, $product );

                if ( $days < 1 ) {
                        return false;
                }

                return ( time() - (int) $created->getTimestamp() ) <= $days * DAY_IN_SECONDS;
        }

        /**
         * Whether the product counts as a bestseller, from its real sales counter.
         *
         * @param object $product Product.
         */
        private function is_hot( object $product ): bool {
                if ( ! method_exists( $product, 'get_total_sales' ) ) {
                        return false;
                }

                $sales = (int) $product->get_total_sales();

                /**
                 * Units sold before a product is badged as a bestseller.
                 *
                 * @param int    $threshold Default 50.
                 * @param object $product   Product.
                 */
                $threshold = (int) apply_filters( 'virgol/card/hot_sales_threshold', 50, $product );

                return $threshold > 0 && $sales >= $threshold;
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
                /*
                 * Cards can appear on any page (home sections, builder templates,
                 * Elementor grids). WooCommerce only enqueues its AJAX add-to-cart
                 * handler on shop pages, so the card asks for it explicitly when the
                 * store is present and the card shows a cart button.
                 */
                if ( class_exists( '\\VIRGOL\\Core\\Commerce\\WooStatus' ) && \VIRGOL\Core\Commerce\WooStatus::active() && function_exists( 'wp_enqueue_script' ) ) {
                        if ( wp_script_is( 'wc-add-to-cart', 'registered' ) ) {
                                wp_enqueue_script( 'wc-add-to-cart' );
                        }
                }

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

        /**
         * Discount chip: the real percentage, computed from WooCommerce prices.
         *
         * Distinct from the sale badge (a label); this is a numeric chip and is
         * skipped entirely when the numbers do not support a discount.
         *
         * @param object $product Product.
         */
        private function render_discount( object $product ): string {
                $percent = $this->discount_percent( $product );

                if ( $percent < 1 ) {
                        return '';
                }

                return '<span class="virgol-card-discount">-' . esc_html( (string) $percent ) . '%</span>';
        }

        /**
         * Colour/size swatches from the product's real attributes.
         *
         * Output is a list of links to the product (no JS required to be useful),
         * capped at six with a remainder counter. A colour term whose slug is a hex
         * value is painted directly; otherwise the slug becomes a modifier class so
         * the theme CSS can style named colours.
         *
         * @param object $product Product.
         */
        private function render_swatches( object $product ): string {
                if ( ! method_exists( $product, 'is_type' ) || ! $product->is_type( 'variable' ) ) {
                        return '';
                }

                if ( ! function_exists( 'wc_get_product_terms' ) || ! method_exists( $product, 'get_attributes' ) ) {
                        return '';
                }

                $attributes = (array) $product->get_attributes();
                $link       = method_exists( $product, 'get_permalink' ) ? (string) $product->get_permalink() : '';
                $swatches   = array();

                foreach ( $attributes as $attribute ) {
                        if ( ! is_object( $attribute ) || ! method_exists( $attribute, 'get_name' ) ) {
                                continue;
                        }

                        $name = (string) $attribute->get_name();

                        if ( 0 !== strpos( $name, 'pa_' ) && ! in_array( $name, array( 'color', 'colour', 'size' ), true ) ) {
                                continue;
                        }

                        $terms = wc_get_product_terms( (int) $product->get_id(), $name, array( 'fields' => 'all' ) );

                        if ( is_wp_error( $terms ) || ! $terms ) {
                                continue;
                        }

                        foreach ( $terms as $term ) {
                                if ( ! is_object( $term ) || ! isset( $term->slug ) ) {
                                        continue;
                                }

                                $slug    = (string) $term->slug;
                                $is_hex  = (bool) preg_match( '/^[0-9a-f]{6}$/i', $slug );
                                $style   = $is_hex ? ' style="--vgl-swatch:#' . esc_attr( $slug ) . '"' : '';
                                $class   = 'virgol-card-swatch' . ( $is_hex ? ' virgol-card-swatch--hex' : ' virgol-card-swatch--' . sanitize_html_class( $slug ) );

                                $swatches[] = sprintf(
                                        '<a class="%s" href="%s"%s title="%s" aria-label="%s"></a>',
                                        esc_attr( $class ),
                                        esc_url( (string) add_query_arg( $name, $slug, $link ) ),
                                        $style, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from an escaped hex value.
                                        esc_attr( (string) $term->name ),
                                        esc_attr( (string) $term->name )
                                );
                        }
                }

                if ( ! $swatches ) {
                        return '';
                }

                $extra = '';
                if ( count( $swatches ) > 6 ) {
                        $extra    = '<span class="virgol-card-swatch-more">+' . ( count( $swatches ) - 6 ) . '</span>';
                        $swatches = array_slice( $swatches, 0, 6 );
                }

                return '<div class="virgol-card-swatches">' . implode( '', $swatches ) . $extra . '</div>';
        }

        /**
         * Quick View entry point (REST-backed, degrades to the product page).
         *
         * @param object $product Product.
         */
        private function render_quick_view( object $product ): string {
                $pid = (int) $product->get_id();
                $url = method_exists( $product, 'get_permalink' ) ? (string) $product->get_permalink() : '';

                return sprintf(
                        '<button type="button" class="virgol-card-action virgol-card-quick-view" data-virgol-quick-view="%d" data-product-url="%s" aria-label="%s">%s</button>',
                        $pid,
                        esc_url( $url ),
                        esc_attr__( 'نمایش سریع', 'virgol-child' ),
                        esc_html__( 'نمایش سریع', 'virgol-child' )
                );
        }

        /**
         * Wishlist entry point, wired to the favorites module's REST route.
         *
         * @param object $product Product.
         */
        private function render_wishlist( object $product ): string {
                return sprintf(
                        '<button type="button" class="virgol-card-action virgol-card-wishlist" data-virgol-wishlist="%d" aria-pressed="false" aria-label="%s">%s</button>',
                        (int) $product->get_id(),
                        esc_attr__( 'افزودن به علاقه‌مندی‌ها', 'virgol-child' ),
                        esc_html__( 'علاقه‌مندی', 'virgol-child' )
                );
        }

        /**
         * Compare entry point.
         *
         * A comparison table is a separate subsystem; the card only offers the
         * control when an integration registers itself, so the theme never ships a
         * button that does nothing.
         *
         * @param object $product Product.
         */
        private function render_compare( object $product ): string {
                /**
                 * Whether a compare integration is available.
                 *
                 * @param bool   $enabled Default false.
                 * @param object $product Product.
                 */
                if ( true !== apply_filters( 'virgol/card/compare_enabled', false, $product ) ) {
                        return '';
                }

                return sprintf(
                        '<button type="button" class="virgol-card-action virgol-card-compare" data-virgol-compare="%d" aria-label="%s">%s</button>',
                        (int) $product->get_id(),
                        esc_attr__( 'افزودن به مقایسه', 'virgol-child' ),
                        esc_html__( 'مقایسه', 'virgol-child' )
                );
        }
}
