<?php
/**
 * VIRGOL Visual Builder - Header/Footer Builder (VGL-037..039).
 *
 * Components render structural store chrome through the pipeline slots of
 * the child theme:
 *  - `header-builder`: sticky bar rows (logo/menu/search/nav elements),
 *    multiple headers via conditions (slot header.builder + sticky/mobile).
 *  - `footer-builder`: columns/copyright rows (slot footer.builder).
 *  - `mega-menu`     : menu with rich panels (columns of links + banner)
 *                      rendered from a JSON definition; walker consumes it.
 *
 * @package VIRGOL\VisualBuilder\Shop
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Shop;

use VIRGOL\VisualBuilder\Schema\ComponentRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Header/footer builder.
 */
final class ChromeBuilder {

        /**
         * Registers components.
         *
         * @param ComponentRegistry $registry Registry.
         */
        public function register_components( ComponentRegistry $registry ): void {
                // Header builder component.
                $registry->register(
                        array(
                                'type'     => 'header-builder',
                                'label'    => 'هدر',
                                'icon'     => 'header',
                                'category' => 'header',
                                'kind'             => ComponentRegistry::KIND_CONTAINER,
                                'allowed_children' => array( 'heading', 'text', 'button', 'image', 'shortcode', 'nav-elements', 'mega-menu' ),
                                'controls' => array(
                                        'variant'         => array( 'label' => 'حالت', 'type' => 'select', 'default' => 'default', 'options' => array( 'default' => 'عادی', 'sticky' => 'چسبان', 'mobile' => 'موبایل' ) ),
                                        'height'          => array( 'label' => 'ارتفاع (px)', 'type' => 'number', 'default' => 72, 'min' => 48, 'max' => 140 ),
                                        'background'      => array( 'label' => 'رنگ پس‌زمینه', 'type' => 'color', 'default' => '' ),
                                        'sticky_enabled'  => array( 'label' => 'چسبان شدن', 'type' => 'toggle', 'default' => true ),
                                        'border_bottom'   => array( 'label' => 'خط زیرین', 'type' => 'toggle', 'default' => true ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node, string $children_html ): string {
                                        return self::render_header( $node, $children_html );
                                },
                        )
                );

                // Nav elements component (child HeaderElements markup via shortcode).
                $registry->register(
                        array(
                                'type'     => 'nav-elements',
                                'label'    => 'عناصر ناوبری',
                                'icon'     => 'nav',
                                'category' => 'header',
                                'controls' => array(
                                        'search'  => array( 'label' => 'جستجو', 'type' => 'toggle', 'default' => true ),
                                        'account' => array( 'label' => 'حساب کاربری', 'type' => 'toggle', 'default' => true ),
                                        'cart'    => array( 'label' => 'سبد خرید', 'type' => 'toggle', 'default' => true ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node ): string {
                                        $s = $node['settings'] ?? array();

                                        // Delegates to the child theme shortcode (single markup source).
                                        return do_shortcode(
                                                sprintf(
                                                        '[virgol_nav_elements search="%1$s" account="%2$s" cart="%3$s"]',
                                                        isset( $s['search'] ) ? ( $s['search'] ? 'yes' : 'no' ) : 'yes',
                                                        isset( $s['account'] ) ? ( $s['account'] ? 'yes' : 'no' ) : 'yes',
                                                        isset( $s['cart'] ) ? ( $s['cart'] ? 'yes' : 'no' ) : 'yes'
                                                )
                                        );
                                },
                        )
                );

                // Mega menu component.
                $registry->register(
                        array(
                                'type'     => 'mega-menu',
                                'label'    => 'مگامنو',
                                'icon'     => 'megamenu',
                                'category' => 'header',
                                'controls' => array(
                                        'menu_title' => array( 'label' => 'عنوان آیتم', 'type' => 'text', 'default' => 'دسته‌بندی محصولات' ),
                                        'menu_link'  => array( 'label' => 'لینک آیتم', 'type' => 'text', 'default' => '' ),
                                        'columns'    => array( 'label' => 'ستون‌های پنل', 'type' => 'number', 'default' => 3, 'min' => 1, 'max' => 5 ),
                                        'items'      => array( 'label' => 'لینک‌ها (عنوان | لینک در هر خط)', 'type' => 'textarea', 'default' => '' ),
                                        'banner_id'  => array( 'label' => 'تصویر بنر پنل', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 999999 ),
                                ),
                                'defaults' => array( 'columns' => 3 ),
                                'render'   => static function ( array $node ): string {
                                        return self::render_mega_menu( $node );
                                },
                        )
                );

                // Footer builder component.
                $registry->register(
                        array(
                                'type'     => 'footer-builder',
                                'label'    => 'فوتر',
                                'icon'     => 'footer',
                                'category' => 'header',
                                'kind'             => ComponentRegistry::KIND_CONTAINER,
                                'allowed_children' => array( 'heading', 'text', 'shortcode' ),
                                'controls' => array(
                                        'background'    => array( 'label' => 'رنگ پس‌زمینه', 'type' => 'color', 'default' => '' ),
                                        'show_copyright' => array( 'label' => 'خط کپی‌رایت', 'type' => 'toggle', 'default' => true ),
                                        'copyright_text' => array( 'label' => 'متن کپی‌رایت', 'type' => 'text', 'default' => '' ),
                                ),
                                'defaults' => array(),
                                'render'   => static function ( array $node, string $children_html ): string {
                                        return self::render_footer( $node, $children_html );
                                },
                        )
                );
        }

        /**
         * Header renderer (VGL-037/038).
         *
         * @param array<string, mixed> $node          Node.
         * @param string               $children_html Children.
         */
        private static function render_header( array $node, string $children_html ): string {
                $s      = $node['settings'] ?? array();
                $height = max( 48, min( 140, (int) ( $s['height'] ?? 72 ) ) );
                $variant = (string) ( $s['variant'] ?? 'default' );

                $cls = array( 'virgol-header', 'virgol-header--' . $variant );

                if ( ! empty( $s['sticky_enabled'] ) ) {
                        $cls[] = 'virgol-header--sticky-enabled';
                }

                if ( ! empty( $s['border_bottom'] ) ) {
                        $cls[] = 'virgol-header--bordered';
                }

                $style  = 'height:' . $height . 'px;';
                $style .= ! empty( $s['background'] ) ? 'background:' . esc_attr( (string) $s['background'] ) . ';' : '';

                return sprintf(
                        '<header class="%1$s" style="%2$s" data-virgol-header="%3$s"><div class="virgol-container"><div class="virgol-header__inner">%4$s</div></div></header>',
                        esc_attr( implode( ' ', $cls ) ),
                        esc_attr( $style ),
                        esc_attr( $variant ),
                        $children_html
                );
        }

        /**
         * Mega menu renderer (VGL-040).
         *
         * @param array<string, mixed> $node Node.
         */
        private static function render_mega_menu( array $node ): string {
                $s      = $node['settings'] ?? array();
                $title  = (string) ( $s['menu_title'] ?? '' );
                $link   = (string) ( $s['menu_link'] ?? '' );
                $columns = max( 1, min( 5, (int) ( $s['columns'] ?? 3 ) ) );

                if ( '' === $title ) {
                        return '';
                }

                // Panel items: "عنوان | لینک" per line.
                $items_html = '';

                foreach ( array_filter( array_map( 'trim', explode( "\n", (string) ( $s['items'] ?? '' ) ) ) ) as $line ) {
                        $parts = array_map( 'trim', explode( '|', $line, 2 ) );
                        $label = (string) ( $parts[0] ?? '' );
                        $url   = (string) ( $parts[1] ?? '' );

                        if ( '' === $label ) {
                                continue;
                        }

                        $items_html .= sprintf(
                                '<li><a href="%1$s">%2$s</a></li>',
                                esc_url( $url ),
                                esc_html( $label )
                        );
                }

                $banner = '';

                if ( ! empty( $s['banner_id'] ) ) {
                        $src = wp_get_attachment_image_url( (int) $s['banner_id'], 'medium' );

                        if ( $src ) {
                                $banner = sprintf( '<div class="virgol-mega__banner"><img src="%1$s" alt="" loading="lazy" /></div>', esc_url( (string) $src ) );
                        }
                }

                return sprintf(
                        '<nav class="virgol-mega" data-virgol-mega>
                                <a class="virgol-mega__trigger" href="%1$s">%2$s <span class="virgol-mega__arrow" aria-hidden="true">▾</span></a>
                                <div class="virgol-mega__panel" style="grid-template-columns:repeat(%3$d,minmax(0,1fr))">
                                        <ul class="virgol-mega__list">%4$s</ul>
                                        %5$s
                                </div>
                        </nav>',
                        esc_url( $link ),
                        esc_html( $title ),
                        $columns,
                        $items_html,
                        $banner
                );
        }

        /**
         * Footer renderer (VGL-039).
         *
         * @param array<string, mixed> $node          Node.
         * @param string               $children_html Children.
         */
        private static function render_footer( array $node, string $children_html ): string {
                $s = $node['settings'] ?? array();

                $style = ! empty( $s['background'] ) ? 'background:' . esc_attr( (string) $s['background'] ) . ';' : '';

                $copyright = '';

                if ( ! empty( $s['show_copyright'] ) ) {
                        $text = (string) ( $s['copyright_text'] ?? '' );

                        if ( '' === $text ) {
                                $text = sprintf(
                                        /* translators: 1: year, 2: site name */
                                        __( 'تمامی حقوق برای %2$s محفوظ است. © %1$s', 'virgol-visual-builder' ),
                                        virgol_fa_number( (string) date_i18n( 'Y' ) ),
                                        get_bloginfo( 'name' )
                                );
                        }

                        $copyright = '<div class="virgol-footer__copyright">' . esc_html( $text ) . '</div>';
                }

                return sprintf(
                        '<footer class="virgol-footer" style="%1$s"><div class="virgol-container"><div class="virgol-footer__inner">%2$s</div>%3$s</div></footer>',
                        esc_attr( $style ),
                        $children_html,
                        $copyright
                );
        }

        /**
         * Registers frontend chrome assets (conditional: pages using chrome).
         */
        public function enqueue_assets(): void {
                $css = VIRGOL_VB_DIR . 'assets/css/chrome.css';
                $js  = VIRGOL_VB_DIR . 'assets/js/chrome.js';

                if ( is_file( $css ) ) {
                        wp_enqueue_style(
                                'virgol-chrome',
                                VIRGOL_VB_URL . 'assets/css/chrome.css',
                                array( 'virgol-layout' ),
                                (string) filemtime( $css )
                        );
                }

                if ( is_file( $js ) ) {
                        wp_enqueue_script(
                                'virgol-chrome',
                                VIRGOL_VB_URL . 'assets/js/chrome.js',
                                array(),
                                (string) filemtime( $js ),
                                true
                        );
                }
        }
}