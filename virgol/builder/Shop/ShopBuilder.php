<?php
/**
 * VIRGOL Visual Builder - Shop Builder components (VGL-028/029/030).
 *
 * Registers shop-facing components into the builder registry:
 *  - `shop-grid`      : renders the CURRENT archive query (real WP/WC loop)
 *                       through the unified card renderer, with grid/list
 *                       modes and empty states.
 *  - `category-banner`: term banner + description for product archives.
 *  - `shop-filters`   : filter widget shell (data consumed by the child
 *                       theme AJAX filters - VGL-031 contract boundary).
 *
 * @package VIRGOL\VisualBuilder\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Shop;

use VIRGOL\VisualBuilder\Product\CardRenderer;
use VIRGOL\VisualBuilder\Schema\ComponentRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Shop builder.
 */
final class ShopBuilder {

        /**
         * Unified card renderer.
         *
         * @var CardRenderer
         */
        private CardRenderer $cards;

        /**
         * Constructor.
         *
         * @param CardRenderer $cards Card renderer.
         */
        public function __construct( CardRenderer $cards ) {
                $this->cards = $cards;
        }

        /**
         * Registers the shop components.
         *
         * @param ComponentRegistry $registry Registry.
         */
        public function register_components( ComponentRegistry $registry ): void {
                // Shop grid: renders the current archive query.
                $registry->register(
                        array(
                                'type'     => 'shop-grid',
                                'label'    => 'شبکه محصولات آرشیو',
                                'icon'     => 'shop-grid',
                                'category' => 'shop',
                                'controls' => array(
                                        'columns'         => array( 'label' => 'تعداد ستون', 'type' => 'select', 'default' => '4', 'options' => array( '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵' ) ),
                                        'layout'          => array( 'label' => 'حالت نمایش', 'type' => 'select', 'default' => 'grid', 'options' => array( 'grid' => 'شبکه‌ای', 'list' => 'لیستی' ) ),
                                        'preset'          => array( 'label' => 'پریست کارت', 'type' => 'select', 'default' => 'default', 'options' => array( 'default' => 'پیش‌فرض', 'minimal' => 'مینیمال', 'bold' => 'پررنگ', 'wide' => 'عریض' ) ),
                                        'hover_effect'    => array( 'label' => 'افکت هاور', 'type' => 'select', 'default' => 'lift', 'options' => array( 'none' => 'بدون افکت', 'lift' => 'بالا آمدن', 'zoom' => 'زوم تصویر', 'reveal-cart' => 'نمایش دکمه خرید' ) ),
                                        'empty_text'      => array( 'label' => 'متن حالت خالی', 'type' => 'text', 'default' => 'محصولی مطابق فیلترها یافت نشد' ),
                                        'show_pagination' => array( 'label' => 'نمایش صفحه‌بندی', 'type' => 'toggle', 'default' => true ),
                                ),
                                'defaults' => array( 'columns' => '4', 'layout' => 'grid', 'show_pagination' => true ),
                                'render'   => function ( array $node, string $children_html, array $context ): string {
                                        return $this->render_shop_grid( $node, $context );
                                },
                        )
                );

                // Category banner: term hero.
                $registry->register(
                        array(
                                'type'     => 'category-banner',
                                'label'    => 'بنر دسته‌بندی',
                                'icon'     => 'banner',
                                'category' => 'shop',
                                'controls' => array(
                                        'show_title'     => array( 'label' => 'نمایش عنوان', 'type' => 'toggle', 'default' => true ),
                                        'show_desc'      => array( 'label' => 'نمایش توضیحات', 'type' => 'toggle', 'default' => true ),
                                        'show_count'     => array( 'label' => 'نمایش تعداد محصول', 'type' => 'toggle', 'default' => true ),
                                        'banner_id'      => array( 'label' => 'شناسه تصویر بنر (اختیاری)', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 999999 ),
                                        'fallback_title' => array( 'label' => 'عنوان جایگزین (غیرآرشیو)', 'type' => 'text', 'default' => '' ),
                                        'height'         => array( 'label' => 'ارتفاع بنر (px)', 'type' => 'number', 'default' => 220, 'min' => 120, 'max' => 480 ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node ): string {
                                        return self::render_category_banner( $node );
                                },
                        )
                );

                // Shop filters shell (AJAX engine owned by child theme).
                $registry->register(
                        array(
                                'type'     => 'shop-filters',
                                'label'    => 'فیلترهای فروشگاه',
                                'icon'     => 'filter',
                                'category' => 'shop',
                                'controls' => array(
                                        'show_price'      => array( 'label' => 'فیلتر قیمت', 'type' => 'toggle', 'default' => true ),
                                        'show_category'   => array( 'label' => 'فیلتر دسته‌بندی', 'type' => 'toggle', 'default' => true ),
                                        'show_attributes' => array( 'label' => 'فیلتر ویژگی‌ها', 'type' => 'toggle', 'default' => true ),
                                        'show_stock'      => array( 'label' => 'فقط کالاهای موجود', 'type' => 'toggle', 'default' => true ),
                                        'show_sale'       => array( 'label' => 'فقط تخفیف‌دارها', 'type' => 'toggle', 'default' => true ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node ): string {
                                        return self::render_filters_shell( $node );
                                },
                        )
                );
        }

        /**
         * Renders the current archive query through the unified card renderer.
         *
         * @param array<string, mixed> $node    Node.
         * @param array<string, mixed> $context Context.
         */
        private function render_shop_grid( array $node, array $context ): string {
                $s    = $node['settings'] ?? array();
                $page = (array) ( $context['products'] ?? $this->current_archive_products() );

                if ( empty( $page['items'] ) ) {
                        $text = (string) ( $s['empty_text'] ?? 'محصولی مطابق فیلترها یافت نشد' );

                        return sprintf(
                                '<div class="virgol-empty"><div class="virgol-empty__icon" aria-hidden="true">🛒</div><p>%s</p></div>',
                                esc_html( $text )
                        );
                }

                $columns = (string) ( $s['columns'] ?? '4' );
                $grid    = sprintf(
                        'virgol-grid virgol-grid--%s',
                        in_array( $columns, array( '2', '3', '4', '5' ), true ) ? $columns : '4'
                );

                $html  = '<div data-virgol-shop-results="' . esc_attr( (string) ( $page['found'] ?? count( $page['items'] ) ) ) . '">';
                $html .= $this->cards->render_list(
                        $page['items'],
                        array(
                                'preset'       => (string) ( $s['preset'] ?? 'default' ),
                                'hover_effect' => (string) ( $s['hover_effect'] ?? 'lift' ),
                                'layout'       => (string) ( $s['layout'] ?? 'grid' ),
                        ),
                        $grid
                );

                if ( ! empty( $s['show_pagination'] ) ) {
                        $html .= $this->render_pagination( (int) ( $page['found'] ?? 0 ), (int) ( $page['paged'] ?? 1 ), (int) ( $page['per_page'] ?? 12 ) );
                }

                $html .= '</div>';

                return $html;
        }

        /**
         * Current archive products from the main query (official APIs).
         *
         * @return array<string, mixed> {items, found, paged, per_page}
         */
        private function current_archive_products(): array {
                $query = $GLOBALS['wp_query'] ?? null;

                if ( ! is_object( $query ) || ! method_exists( $query, 'get' ) || empty( $query->posts ) ) {
                        return array( 'items' => array(), 'found' => 0, 'paged' => 1, 'per_page' => 12 );
                }

                $items = array();

                foreach ( $query->posts as $post ) {
                        if ( function_exists( 'wc_get_product' ) ) {
                                $product = wc_get_product( $post->ID );

                                if ( $product ) {
                                        $items[] = $product;
                                }
                        }
                }

                return array(
                        'items'    => $items,
                        'found'    => (int) ( $query->found_posts ?? count( $items ) ),
                        'paged'    => max( 1, (int) ( $query->get( 'paged' ) ?? 1 ) ),
                        'per_page' => max( 1, (int) ( $query->get( 'posts_per_page' ) ?? 12 ) ),
                );
        }

        /**
         * Pagination markup (numbers + prev/next, Persian digits).
         *
         * @param int $found    Total found.
         * @param int $paged    Current page.
         * @param int $per_page Per page.
         */
        private function render_pagination( int $found, int $paged, int $per_page ): string {
                $total = max( 1, (int) ceil( $found / max( 1, $per_page ) ) );

                if ( $total <= 1 ) {
                        return '';
                }

                $pages = array();

                for ( $i = 1; $i <= $total; $i++ ) {
                        $cls     = 'virgol-page' . ( $i === $paged ? ' is-current' : '' );
                        $pages[] = sprintf(
                                '<button type="button" class="%1$s" data-page="%2$d">%3$s</button>',
                                esc_attr( $cls ),
                                $i,
                                esc_html( virgol_fa_number( (string) $i ) )
                        );
                }

                return sprintf(
                        '<nav class="virgol-pagination" data-virgol-pagination data-total="%1$s">%2$s</nav>',
                        esc_attr( virgol_fa_number( (string) $total ) ),
                        implode( '', $pages )
                );
        }

        /**
         * Category banner (term-aware).
         *
         * @param array<string, mixed> $node Node.
         */
        private static function render_category_banner( array $node ): string {
                $s = $node['settings'] ?? array();

                $title = '';
                $desc  = '';
                $count = 0;

                if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
                        $term = get_queried_object();

                        if ( $term && isset( $term->name ) ) {
                                $title = (string) $term->name;
                                $desc  = (string) ( $term->description ?? '' );
                                $count = (int) ( $term->count ?? 0 );
                        }
                }

                if ( '' === $title ) {
                        $title = (string) ( $s['fallback_title'] ?? '' );
                }

                if ( '' === $title ) {
                        return '';
                }

                $style = sprintf( 'min-height:%dpx;', max( 120, min( 480, (int) ( $s['height'] ?? 220 ) ) ) );

                if ( ! empty( $s['banner_id'] ) ) {
                        $src = wp_get_attachment_image_url( (int) $s['banner_id'], 'full' );

                        if ( $src ) {
                                $style .= sprintf( 'background-image:url(%s);background-size:cover;background-position:center;', esc_url( (string) $src ) );
                        }
                }

                $html  = '<section class="virgol-cat-banner" style="' . esc_attr( $style ) . '">';
                $html .= '<div class="virgol-cat-banner__inner">';

                if ( ! empty( $s['show_title'] ) ) {
                        $html .= '<h1 class="virgol-cat-banner__title">' . esc_html( $title ) . '</h1>';
                }

                if ( ! empty( $s['show_desc'] ) && '' !== $desc ) {
                        $html .= '<div class="virgol-cat-banner__desc">' . wp_kses_post( wpautop( $desc ) ) . '</div>';
                }

                if ( ! empty( $s['show_count'] ) && $count > 0 ) {
                        $html .= '<span class="virgol-badge virgol-badge--soft virgol-cat-banner__count">' . esc_html( virgol_fa_number( (string) $count ) . ' محصول' ) . '</span>';
                }

                $html .= '</div></section>';

                return $html;
        }

        /**
         * Filter shell markup (child JS hydrates + REST executes).
         *
         * @param array<string, mixed> $node Node.
         */
        private static function render_filters_shell( array $node ): string {
                $s = $node['settings'] ?? array();

                $sections = '';

                if ( ! empty( $s['show_price'] ) ) {
                        $sections .= sprintf(
                                '<div class="virgol-filter-group" data-virgol-filter-group="price">
                                        <div class="virgol-filter-title">%1$s</div>
                                        <div class="virgol-filter-price">
                                                <input type="number" data-virgol-filter="price_min" placeholder="از" min="0" />
                                                <input type="number" data-virgol-filter="price_max" placeholder="تا" min="0" />
                                        </div>
                                </div>',
                                esc_html__( 'محدوده قیمت', 'virgol-visual-builder' )
                        );
                }

                if ( ! empty( $s['show_category'] ) ) {
                        $sections .= sprintf(
                                '<div class="virgol-filter-group" data-virgol-filter-group="category">
                                        <div class="virgol-filter-title">%1$s</div>
                                        <div class="virgol-filter-options" data-virgol-filter-options="category"></div>
                                </div>',
                                esc_html__( 'دسته‌بندی', 'virgol-visual-builder' )
                        );
                }

                if ( ! empty( $s['show_attributes'] ) ) {
                        $sections .= sprintf(
                                '<div class="virgol-filter-group" data-virgol-filter-group="attributes">
                                        <div class="virgol-filter-title">%1$s</div>
                                        <div class="virgol-filter-options" data-virgol-filter-options="attributes"></div>
                                </div>',
                                esc_html__( 'ویژگی‌ها', 'virgol-visual-builder' )
                        );
                }

                $extras = '';

                if ( ! empty( $s['show_stock'] ) ) {
                        $extras .= sprintf(
                                '<label class="virgol-filter-check"><input type="checkbox" data-virgol-filter="in_stock" /> %s</label>',
                                esc_html__( 'فقط کالاهای موجود', 'virgol-visual-builder' )
                        );
                }

                if ( ! empty( $s['show_sale'] ) ) {
                        $extras .= sprintf(
                                '<label class="virgol-filter-check"><input type="checkbox" data-virgol-filter="on_sale" /> %s</label>',
                                esc_html__( 'فقط تخفیف‌دارها', 'virgol-visual-builder' )
                        );
                }

                return sprintf(
                        '<aside class="virgol-shop-filters" data-virgol-filters>
                                <div class="virgol-filter-head">%1$s<button type="button" class="virgol-filter-reset" data-virgol-filter-reset>%2$s</button></div>
                                %3$s
                                <div class="virgol-filter-extras">%4$s</div>
                        </aside>',
                        esc_html__( 'فیلترها', 'virgol-visual-builder' ),
                        esc_html__( 'حذف فیلترها', 'virgol-visual-builder' ),
                        $sections,
                        $extras
                );
        }
}
