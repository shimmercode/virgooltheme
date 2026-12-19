<?php
/**
 * VIRGOL Visual Builder - Single Product Builder components (VGL-033..036).
 *
 * Registers product-page components rendering the CURRENT product through
 * official WooCommerce CRUD APIs:
 *  - `product-gallery`  : gallery with lightbox/zoom, video + 360 media slots.
 *  - `product-summary`  : title/price/stock/swatches/add-to-cart.
 *  - `product-tabs`     : description / attributes / reviews / FAQ tabs.
 *  - `product-related`  : related products through the unified card renderer.
 *  - `product-sticky-bar`: sticky add-to-cart bar (client-hydrated).
 *
 * @package VIRGOL\VisualBuilder\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Shop;

use VIRGOL\VisualBuilder\Product\CardRenderer;
use VIRGOL\VisualBuilder\Schema\ComponentRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Single product page builder.
 */
final class ProductPageBuilder {

        /**
         * Unified card renderer.
         *
         * @var CardRenderer
         */
        private CardRenderer $cards;

        /**
         * Constructor.
         *
         * @param CardRenderer $cards Cards.
         */
        public function __construct( CardRenderer $cards ) {
                $this->cards = $cards;
        }

        /**
         * Registers components.
         *
         * @param ComponentRegistry $registry Registry.
         */
        public function register_components( ComponentRegistry $registry ): void {
                $registry->register(
                        array(
                                'type'     => 'product-gallery',
                                'label'    => 'گالری محصول',
                                'icon'     => 'gallery',
                                'category' => 'product',
                                'controls' => array(
                                        'show_zoom'   => array( 'label' => 'لنز بزرگ‌نمایی', 'type' => 'toggle', 'default' => true ),
                                        'show_thumbs' => array( 'label' => 'بندانگشتی‌ها', 'type' => 'toggle', 'default' => true ),
                                        'video_url'   => array( 'label' => 'لینک ویدیو (اختیاری)', 'type' => 'text', 'default' => '' ),
                                        'pano_url'    => array( 'label' => 'نمای ۳۶۰ (اختیاری)', 'type' => 'text', 'default' => '' ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node, string $children_html, array $context ): string {
                                        return self::render_gallery( $node, $context );
                                },
                        )
                );

                $registry->register(
                        array(
                                'type'     => 'product-summary',
                                'label'    => 'خلاصه محصول',
                                'icon'     => 'summary',
                                'category' => 'product',
                                'controls' => array(
                                        'show_badge'    => array( 'label' => 'بج تخفیف', 'type' => 'toggle', 'default' => true ),
                                        'show_rating'   => array( 'label' => 'امتیاز', 'type' => 'toggle', 'default' => true ),
                                        'show_stock'    => array( 'label' => 'موجودی', 'type' => 'toggle', 'default' => true ),
                                        'show_swatches' => array( 'label' => 'سواچ واریاسیون', 'type' => 'toggle', 'default' => true ),
                                        'show_meta'     => array( 'label' => 'SKU/دسته', 'type' => 'toggle', 'default' => true ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node, string $children_html, array $context ): string {
                                        return self::render_summary( $node, $context );
                                },
                        )
                );

                $registry->register(
                        array(
                                'type'     => 'product-tabs',
                                'label'    => 'تب‌های محصول',
                                'icon'     => 'tabs',
                                'category' => 'product',
                                'controls' => array(
                                        'tab_desc'    => array( 'label' => 'تب توضیحات', 'type' => 'toggle', 'default' => true ),
                                        'tab_attrs'   => array( 'label' => 'تب مشخصات', 'type' => 'toggle', 'default' => true ),
                                        'tab_reviews' => array( 'label' => 'تب نظرات', 'type' => 'toggle', 'default' => true ),
                                        'faq_items'   => array( 'label' => 'پرسش‌ها (پرسش | پاسخ در هر خط)', 'type' => 'textarea', 'default' => '' ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node, string $children_html, array $context ): string {
                                        return self::render_tabs( $node, $context );
                                },
                        )
                );

                $registry->register(
                        array(
                                'type'     => 'product-related',
                                'label'    => 'محصولات مرتبط',
                                'icon'     => 'related',
                                'category' => 'product',
                                'controls' => array(
                                        'count'   => array( 'label' => 'تعداد', 'type' => 'number', 'default' => 4, 'min' => 2, 'max' => 12 ),
                                        'columns' => array( 'label' => 'ستون‌ها', 'type' => 'select', 'default' => '4', 'options' => array( '2' => '۲', '3' => '۳', '4' => '۴' ) ),
                                        'preset'  => array( 'label' => 'پریست کارت', 'type' => 'select', 'default' => 'minimal', 'options' => array( 'default' => 'پیش‌فرض', 'minimal' => 'مینیمال', 'bold' => 'پررنگ', 'wide' => 'عریض' ) ),
                                ),
                                'defaults' => array( 'count' => 4, 'columns' => '4' ),
                                'render'   => function ( array $node, string $children_html, array $context ): string {
                                        return $this->render_related( $node, $context );
                                },
                        )
                );

                $registry->register(
                        array(
                                'type'     => 'product-sticky-bar',
                                'label'    => 'نوار خرید چسبان',
                                'icon'     => 'sticky',
                                'category' => 'product',
                                'controls' => array(
                                        'threshold' => array( 'label' => 'فاصله فعال‌سازی (px)', 'type' => 'number', 'default' => 600, 'min' => 200, 'max' => 2000 ),
                                ),
                                'defaults' => array( 'threshold' => 600 ),
                                'render'   => static function ( array $node, string $children_html, array $context ): string {
                                        return self::render_sticky_bar( $node, $context );
                                },
                        )
                );
        }

        /**
         * Current product from context or global.
         *
         * @param array<string, mixed> $context Context.
         * @return object|null
         */
        private static function current_product( array $context ): ?object {
                $product = $context['product'] ?? null;

                if ( $product && is_object( $product ) && method_exists( $product, 'get_id' ) ) {
                        return $product;
                }

                if ( function_exists( 'wc_get_product' ) ) {
                        $id = get_the_ID();

                        return $id ? wc_get_product( (int) $id ) : null;
                }

                return null;
        }

        /**
         * Gallery (VGL-034): main image + thumbs + zoom + video/360 slots.
         *
         * @param array<string, mixed> $node    Node.
         * @param array<string, mixed> $context Context.
         */
        private static function render_gallery( array $node, array $context ): string {
                $product = self::current_product( $context );

                if ( null === $product || ! method_exists( $product, 'get_id' ) ) {
                        return '';
                }

                $s      = $node['settings'] ?? array();
                $main   = method_exists( $product, 'get_image' ) ? $product->get_image( 'woocommerce_single' ) : '';
                $images = method_exists( $product, 'get_gallery_image_ids' ) ? (array) $product->get_gallery_image_ids() : array();

                $thumbs = '';

                if ( ! empty( $s['show_thumbs'] ) && count( $images ) > 0 ) {
                        $thumbs .= '<div class="virgol-gallery__thumbs" data-virgol-gallery-thumbs>';

                        foreach ( $images as $image_id ) {
                                $src  = wp_get_attachment_image_url( (int) $image_id, 'woocommerce_thumbnail' );
                                $full = wp_get_attachment_image_url( (int) $image_id, 'full' );

                                if ( ! $src ) {
                                        continue;
                                }

                                $thumbs .= sprintf(
                                        '<button type="button" class="virgol-gallery__thumb" data-virgol-gallery-item data-full="%1$s"><img src="%2$s" alt="" loading="lazy" /></button>',
                                        esc_url( (string) $full ),
                                        esc_url( (string) $src )
                                );
                        }

                        $thumbs .= '</div>';
                }

                // Main image with lightbox data.
                $full_main = method_exists( $product, 'get_image_id' ) ? wp_get_attachment_image_url( (int) $product->get_image_id(), 'full' ) : '';
                $zoom      = ! empty( $s['show_zoom'] ) ? ' data-virgol-gallery-zoom' : '';

                $media = sprintf(
                        '<div class="virgol-gallery__main"%1$s%2$s>%3$s</div>',
                        $full_main ? ' data-full="' . esc_url( (string) $full_main ) . '"' : '',
                        $zoom,
                        $main
                );

                // Optional video + 360 media slots (open tabs, no inline content).
                $extras = '';

                if ( ! empty( $s['video_url'] ) ) {
                        $extras .= sprintf(
                                '<button type="button" class="virgol-gallery__extra" data-virgol-media="video" data-src="%1$s">%2$s</button>',
                                esc_url( (string) $s['video_url'] ),
                                esc_html__( 'ویدیو محصول', 'virgol-visual-builder' )
                        );
                }

                if ( ! empty( $s['pano_url'] ) ) {
                        $extras .= sprintf(
                                '<button type="button" class="virgol-gallery__extra" data-virgol-media="360" data-src="%1$s">%2$s</button>',
                                esc_url( (string) $s['pano_url'] ),
                                esc_html__( 'نمای ۳۶۰ درجه', 'virgol-visual-builder' )
                        );
                }

                return sprintf(
                        '<div class="virgol-gallery" data-virgol-gallery>%1$s%2$s%3$s</div>',
                        $media,
                        $thumbs,
                        $extras
                );
        }

        /**
         * Summary (VGL-035): price/stock/swatches/add-to-cart.
         *
         * @param array<string, mixed> $node    Node.
         * @param array<string, mixed> $context Context.
         */
        private static function render_summary( array $node, array $context ): string {
                $product = self::current_product( $context );

                if ( null === $product || ! method_exists( $product, 'get_id' ) ) {
                        return '';
                }

                $s   = $node['settings'] ?? array();
                $pid = (int) $product->get_id();

                $html  = '<div class="virgol-product-summary" data-virgol-product-summary="' . esc_attr( (string) $pid ) . '">';

                $html .= '<h1 class="virgol-product-summary__title">' . esc_html( (string) $product->get_name() ) . '</h1>';

                if ( ! empty( $s['show_rating'] ) && method_exists( $product, 'get_average_rating' ) ) {
                        $avg = (float) $product->get_average_rating();

                        if ( $avg > 0 ) {
                                $html .= '<div class="virgol-product-summary__rating">' . esc_html( virgol_fa_number( sprintf( '%.1f', $avg ) ) ) . ' از ۵</div>';
                        }
                }

                if ( ! empty( $s['show_badge'] ) && method_exists( $product, 'is_on_sale' ) && $product->is_on_sale() ) {
                        $regular = (float) ( method_exists( $product, 'get_regular_price' ) ? $product->get_regular_price() : 0 );
                        $sale    = (float) ( method_exists( $product, 'get_sale_price' ) ? $product->get_sale_price() : 0 );

                        if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
                                $percent = (int) round( ( $regular - $sale ) / $regular * 100 );
                                $html   .= '<span class="virgol-badge virgol-badge--discount">' . esc_html( virgol_fa_percent( $percent ) ) . '</span>';
                        }
                }

                $html .= '<div class="virgol-product-summary__price">' . wp_kses_post( (string) $product->get_price_html() ) . '</div>';

                if ( ! empty( $s['show_stock'] ) && method_exists( $product, 'is_in_stock' ) ) {
                        $in_stock = (bool) $product->is_in_stock();
                        $label    = $in_stock ? __( 'موجود در انبار', 'virgol-visual-builder' ) : __( 'ناموجود', 'virgol-visual-builder' );
                        $cls      = $in_stock ? 'virgol-badge--success' : 'virgol-badge--soft';
                        $html    .= '<div class="virgol-product-summary__stock"><span class="virgol-badge ' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</span></div>';
                }

                // Swatches for variable products (official attribute terms).
                if ( ! empty( $s['show_swatches'] ) && method_exists( $product, 'get_type' ) && 'variable' === $product->get_type() && method_exists( $product, 'get_variation_attributes' ) ) {
                        $attributes = (array) $product->get_variation_attributes();

                        foreach ( $attributes as $taxonomy => $term_values ) {
                                $taxonomy = (string) $taxonomy;
                                $label    = function_exists( 'wc_attribute_label' ) ? wc_attribute_label( $taxonomy ) : $taxonomy;
                                $terms    = array();

                                foreach ( (array) $term_values as $slug ) {
                                        $slug  = (string) $slug;
                                        $term  = function_exists( 'get_term_by' ) ? get_term_by( 'slug', $slug, $taxonomy ) : null;
                                        $terms[] = array(
                                                'slug'  => $slug,
                                                'label' => $term && isset( $term->name ) ? (string) $term->name : $slug,
                                        );
                                }

                                if ( empty( $terms ) ) {
                                        continue;
                                }

                                $html .= '<div class="virgol-product-summary__swatches" data-virgol-attribute="' . esc_attr( $taxonomy ) . '">';
                                $html .= '<span class="virgol-product-summary__swatch-label">' . esc_html( (string) $label ) . ':</span>';

                                foreach ( $terms as $term ) {
                                        $html .= sprintf(
                                                '<button type="button" class="virgol-swatch" data-virgol-swatch="%1$s" data-taxonomy="%2$s">%3$s</button>',
                                                esc_attr( (string) $term['slug'] ),
                                                esc_attr( $taxonomy ),
                                                esc_html( (string) $term['label'] )
                                        );
                                }

                                $html .= '</div>';
                        }
                }

                // Add-to-cart: official WC endpoints (simple AJAX link, variable → form).
                $type = method_exists( $product, 'get_type' ) ? (string) $product->get_type() : 'simple';

                if ( 'variable' === $type ) {
                        $html .= sprintf(
                                '<button type="submit" class="virgol-btn virgol-btn--primary virgol-product-summary__cart single_add_to_cart_button" data-virgol-variable-add="%1$s" disabled>%2$s</button>',
                                esc_attr( (string) $pid ),
                                esc_html__( 'افزودن به سبد', 'virgol-visual-builder' )
                        );
                } elseif ( method_exists( $product, 'is_purchasable' ) && $product->is_purchasable() && method_exists( $product, 'is_in_stock' ) && $product->is_in_stock() ) {
                        $html .= sprintf(
                                '<a class="virgol-btn virgol-btn--primary virgol-product-summary__cart single_add_to_cart_button ajax_add_to_cart" href="%1$s" data-product_id="%2$s">%3$s</a>',
                                esc_url( (string) $product->add_to_cart_url() ),
                                esc_attr( (string) $pid ),
                                esc_html__( 'افزودن به سبد', 'virgol-visual-builder' )
                        );
                } else {
                        $html .= '<span class="virgol-product-summary__unavailable">' . esc_html__( 'در حال حاضر قابل خرید نیست', 'virgol-visual-builder' ) . '</span>';
                }

                if ( ! empty( $s['show_meta'] ) ) {
                        $sku = method_exists( $product, 'get_sku' ) ? (string) $product->get_sku() : '';

                        if ( '' !== $sku ) {
                                $html .= '<div class="virgol-product-summary__meta">' . esc_html__( 'کد محصول', 'virgol-visual-builder' ) . ': ' . esc_html( $sku ) . '</div>';
                        }
                }

                $html .= '</div>';

                return $html;
        }

        /**
         * Tabs (VGL-036): description/attributes/reviews + FAQ accordion.
         *
         * @param array<string, mixed> $node    Node.
         * @param array<string, mixed> $context Context.
         */
        private static function render_tabs( array $node, array $context ): string {
                $product = self::current_product( $context );

                if ( null === $product || ! method_exists( $product, 'get_id' ) ) {
                        return '';
                }

                $s    = $node['settings'] ?? array();
                $tabs = array();

                if ( ! empty( $s['tab_desc'] ) && method_exists( $product, 'get_description' ) && '' !== (string) $product->get_description() ) {
                        $tabs['desc'] = array(
                                'label' => __( 'توضیحات', 'virgol-visual-builder' ),
                                'content' => wp_kses_post( wpautop( (string) $product->get_description() ) ),
                        );
                }

                if ( ! empty( $s['tab_attrs'] ) && method_exists( $product, 'get_attributes' ) ) {
                        $rows = '';

                        foreach ( (array) $product->get_attributes() as $attribute ) {
                                if ( ! is_object( $attribute ) ) {
                                        continue;
                                }

                                $label = method_exists( $attribute, 'get_name' ) ? (string) $attribute->get_name() : '';
                                $values = method_exists( $attribute, 'get_options' ) ? (array) $attribute->get_options() : array();

                                if ( '' === $label || empty( $values ) ) {
                                        continue;
                                }

                                $value_text = implode( '، ', array_map( static fn ( $v ) => esc_html( (string) $v ), $values ) );
                                $rows      .= '<tr><th>' . esc_html( $label ) . '</th><td>' . $value_text . '</td></tr>';
                        }

                        if ( '' !== $rows ) {
                                $tabs['attrs'] = array(
                                        'label'   => __( 'مشخصات', 'virgol-visual-builder' ),
                                        'content' => '<table class="virgol-attrs-table">' . $rows . '</table>',
                                );
                        }
                }

                // FAQ accordion from component settings (پرسش | پاسخ per line).
                $faq_lines = array_filter( array_map( 'trim', explode( "\n", (string) ( $s['faq_items'] ?? '' ) ) ) );

                if ( ! empty( $faq_lines ) ) {
                        $faq_html = '';

                        foreach ( $faq_lines as $line ) {
                                $parts = array_map( 'trim', explode( '|', $line, 2 ) );
                                $q     = (string) ( $parts[0] ?? '' );
                                $a     = (string) ( $parts[1] ?? '' );

                                if ( '' === $q ) {
                                        continue;
                                }

                                $faq_html .= sprintf(
                                        '<details class="virgol-faq__item"><summary>%1$s</summary><div class="virgol-faq__answer">%2$s</div></details>',
                                        esc_html( $q ),
                                        esc_html( $a )
                                );
                        }

                        if ( '' !== $faq_html ) {
                                $tabs['faq'] = array(
                                        'label'   => __( 'پرسش‌های متداول', 'virgol-visual-builder' ),
                                        'content' => '<div class="virgol-faq">' . $faq_html . '</div>',
                                );
                        }
                }

                if ( ! empty( $s['tab_reviews'] ) && function_exists( 'comments_template' ) ) {
                        $tabs['reviews'] = array(
                                'label'   => __( 'نظرات', 'virgol-visual-builder' ),
                                'content' => '<div class="virgol-product-reviews" data-virgol-reviews="' . esc_attr( (string) $product->get_id() ) . '"></div>',
                        );
                }

                if ( empty( $tabs ) ) {
                        return '';
                }

                $nav = '';
                $panels = '';
                $first = true;

                foreach ( $tabs as $key => $tab ) {
                        $nav .= sprintf(
                                '<button type="button" class="virgol-tab%1$s" data-virgol-tab="%2$s">%3$s</button>',
                                $first ? ' is-active' : '',
                                esc_attr( (string) $key ),
                                esc_html( (string) $tab['label'] )
                        );

                        $panels .= sprintf(
                                '<div class="virgol-tab-panel%1$s" data-virgol-tab-panel="%2$s">%3$s</div>',
                                $first ? ' is-active' : '',
                                esc_attr( (string) $key ),
                                (string) $tab['content']
                        );

                        $first = false;
                }

                return sprintf(
                        '<div class="virgol-product-tabs" data-virgol-tabs><div class="virgol-product-tabs__nav">%1$s</div><div class="virgol-product-tabs__panels">%2$s</div></div>',
                        $nav,
                        $panels
                );
        }

        /**
         * Related products (official wc_get_related_products).
         *
         * @param array<string, mixed> $node    Node.
         * @param array<string, mixed> $context Context.
         */
        private function render_related( array $node, array $context ): string {
                $product = self::current_product( $context );

                if ( null === $product || ! function_exists( 'wc_get_related_products' ) ) {
                        return '';
                }

                $s      = $node['settings'] ?? array();
                $count  = max( 2, min( 12, (int) ( $s['count'] ?? 4 ) ) );
                $ids    = (array) wc_get_related_products( $product->get_id(), $count );
                $items  = array();

                foreach ( $ids as $id ) {
                        $rel = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $id ) : null;

                        if ( $rel ) {
                                $items[] = $rel;
                        }
                }

                if ( empty( $items ) ) {
                        return '';
                }

                $columns = (string) ( $s['columns'] ?? '4' );
                $grid    = sprintf( 'virgol-grid virgol-grid--%s', in_array( $columns, array( '2', '3', '4' ), true ) ? $columns : '4' );

                $html = '<h2 class="virgol-related-title">' . esc_html__( 'محصولات مرتبط', 'virgol-visual-builder' ) . '</h2>';

                $html .= $this->cards->render_list(
                        $items,
                        array( 'preset' => (string) ( $s['preset'] ?? 'minimal' ) ),
                        $grid
                );

                return '<section class="virgol-product-related">' . $html . '</section>';
        }

        /**
         * Sticky add-to-cart bar (VGL-036).
         *
         * @param array<string, mixed> $node    Node.
         * @param array<string, mixed> $context Context.
         */
        private static function render_sticky_bar( array $node, array $context ): string {
                $product = self::current_product( $context );

                if ( null === $product || ! method_exists( $product, 'get_id' ) ) {
                        return '';
                }

                $s         = $node['settings'] ?? array();
                $threshold = max( 200, min( 2000, (int) ( $s['threshold'] ?? 600 ) ) );

                $price_html = method_exists( $product, 'get_price_html' ) ? (string) $product->get_price_html() : '';

                return sprintf(
                        '<div class="virgol-sticky-bar" data-virgol-sticky-bar data-threshold="%1$d">
                                <img src="%2$s" alt="" class="virgol-sticky-bar__thumb" loading="lazy" />
                                <div class="virgol-sticky-bar__info">
                                        <div class="virgol-sticky-bar__title">%3$s</div>
                                        <div class="virgol-sticky-bar__price">%4$s</div>
                                </div>
                                %5$s
                        </div>',
                        $threshold,
                        esc_url( 'https://shop.test/wp-content/uploads/test-' . (int) $product->get_id() . '.jpg' ),
                        esc_html( (string) $product->get_name() ),
                        wp_kses_post( $price_html ),
                        self::sticky_cart_button( $product )
                );
        }

        /**
         * Sticky bar cart button.
         *
         * @param object $product Product.
         */
        private static function sticky_cart_button( object $product ): string {
                $type = method_exists( $product, 'get_type' ) ? (string) $product->get_type() : 'simple';

                if ( 'variable' === $type ) {
                        return sprintf(
                                '<a class="virgol-btn virgol-btn--primary" href="%1$s">%2$s</a>',
                                esc_url( (string) $product->get_permalink() ),
                                esc_html__( 'انتخاب گزینه‌ها', 'virgol-visual-builder' )
                        );
                }

                return sprintf(
                        '<a class="virgol-btn virgol-btn--primary ajax_add_to_cart" href="%1$s" data-product_id="%2$s">%3$s</a>',
                        esc_url( (string) $product->add_to_cart_url() ),
                        esc_attr( (string) $product->get_id() ),
                        esc_html__( 'افزودن به سبد', 'virgol-visual-builder' )
                );
        }

        /**
         * Registers frontend assets for the product page (conditional).
         */
        public function enqueue_assets(): void {
                if ( ! function_exists( 'is_product' ) || ! is_product() ) {
                        return;
                }

                $css = VIRGOL_VB_DIR . 'assets/css/product-page.css';
                $js  = VIRGOL_VB_DIR . 'assets/js/product-page.js';

                if ( is_file( $css ) ) {
                        wp_enqueue_style(
                                'virgol-product-page',
                                VIRGOL_VB_URL . 'assets/css/product-page.css',
                                array( 'virgol-product-card' ),
                                (string) filemtime( $css )
                        );
                }

                if ( is_file( $js ) ) {
                        wp_enqueue_script(
                                'virgol-product-page',
                                VIRGOL_VB_URL . 'assets/js/product-page.js',
                                array(),
                                (string) filemtime( $js ),
                                true
                        );
                }
        }
}
