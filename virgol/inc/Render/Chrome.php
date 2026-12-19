<?php
/**
 * VIRGOL Child - Storefront chrome engine (VGL-013/014/041).
 *
 * Renders the VIRGOL header (announcement bar, logotype, mega menu,
 * live search, account/wishlist/cart actions) and the VIRGOL footer
 * (services strip, link columns, trust badges, Jalali copyright).
 *
 * Identity contract: WoodMart's WHB header builder is NOT invoked by the
 * child header.php/footer.php templates - the storefront chrome below is
 * the VIRGOL identity. The parent theme stays untouched (Template:
 * woodmart) and remains fully functional for admin/legacy screens.
 *
 * @package VIRGOL_Child\Render
 */

declare( strict_types = 1 );

namespace VIRGOL_Child\Render;

defined( 'ABSPATH' ) || exit;

/**
 * Storefront chrome renderer.
 */
final class Chrome {

        /**
         * Cart fragment refresh (official WooCommerce filter).
         *
         * Keeps the header cart badge in sync after every AJAX add-to-cart.
         *
         * @param array<string, string> $fragments Woo fragments.
         * @return array<string, string>
         */
        public static function cart_fragments( array $fragments ): array {
                $count = self::cart_count();
                ob_start();
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self::cart_badge() escapes.
                echo self::cart_badge( $count );
                $fragments['span.virgol-cart-badge'] = (string) ob_get_clean();

                ob_start();
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped below.
                echo '<span class="virgol-cart-total">' . wp_kses_post( self::cart_total() ) . '</span>';
                $fragments['span.virgol-cart-total'] = (string) ob_get_clean();

                return $fragments;
        }

        /**
         * Current cart item count.
         */
        public static function cart_count(): int {
                return function_exists( 'WC' ) && null !== WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
        }

        /**
         * Formatted cart total (Persian digits via Woo locale formatting).
         */
        public static function cart_total(): string {
                if ( function_exists( 'WC' ) && null !== WC()->cart ) {
                        return (string) WC()->cart->get_cart_total();
                }

                return '';
        }

        /**
         * Cart badge markup.
         *
         * @param int|null $count Optional pre-computed count.
         */
        public static function cart_badge( ?int $count = null ): string {
                $count = null === $count ? self::cart_count() : $count;

                return '<span class="virgol-cart-badge' . ( $count > 0 ? ' has-items' : '' ) . '">' . esc_html( self::fa_num( (string) $count ) ) . '</span>';
        }

        /**
         * Persian digits helper.
         *
         * @param string $value Raw digits (latin).
         */
        public static function fa_num( string $value ): string {
                return strtr( $value, array(
                        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
                        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
                ) );
        }

        /**
         * Jalali (Solar Hijri) year via PHP intl; falls back to Gregorian.
         */
        public static function jalali_year(): string {
                if ( class_exists( 'IntlDateFormatter' ) ) {
                        try {
                                $fmt = new \IntlDateFormatter( 'fa_IR@calendar=persian', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, wp_timezone(), \IntlDateFormatter::TRADITIONAL, 'yyyy' );

                                return self::fa_num( (string) $fmt->format( time() ) );
                        } catch ( \Throwable $e ) { // phpcs:ignore
                                // Fall through to Gregorian fallback below.
                        }
                }

                return self::fa_num( (string) gmdate( 'Y' ) );
        }

        /**
         * Announcement bar text (Core settings override, else default Persian promo).
         */
        /**
         * Reads a boolean header/footer setting, tolerating a missing Core.
         *
         * @param string $id      Settings id.
         * @param bool   $default Fallback when Core is unavailable.
         */
        private static function flag( string $id, bool $default ): bool {
                $settings = function_exists( 'virgol_child' ) && null !== virgol_child() ? virgol_child()->core_settings() : null;

                if ( $settings && method_exists( $settings, 'get' ) ) {
                        return (bool) $settings->get( $id );
                }

                return $default;
        }

        private static function announcement_text(): string {
                $settings = function_exists( 'virgol_child' ) && null !== virgol_child() ? virgol_child()->core_settings() : null;

                if ( $settings && method_exists( $settings, 'get' ) ) {
                        $custom = (string) $settings->get( 'header.announcement_text' );
                        if ( '' !== $custom ) {
                                return $custom;
                        }
                }

                return 'ارسال رایگان برای سفارش‌های بالای ۵۰۰ هزار تومان — ضمانت اصالت کالا و ۷ روز مهلت بازگشت';
        }

        /**
         * ------------------------------------------------------------------
         * HEADER
         * ------------------------------------------------------------------
         */
        public static function header(): void {
                /*
                 * Header Builder layouts take precedence when one matches the current
                 * request. With no layouts stored, no condition matched, or Core
                 * absent, the built-in header below is the guaranteed fallback.
                 */
                if ( class_exists( '\\VIRGOL\\Core\\Chrome\\HeaderLayouts' ) && class_exists( '\\VIRGOL_Child\\Render\\HeaderRenderer' ) ) {
                        $layout = \VIRGOL\Core\Chrome\HeaderLayouts::for_request();

                        if ( is_array( $layout ) ) {
                                \VIRGOL_Child\Render\HeaderRenderer::render( $layout );

                                return;
                        }
                }

                $classes = 'virgol-chrome';

                if ( self::flag( 'header.sticky', true ) ) {
                        $classes .= ' virgol-chrome--sticky';
                }
                ?>
                <div class="<?php echo esc_attr( $classes ); ?>">
                        <?php self::announcement_bar(); ?>
                        <?php self::header_main(); ?>
                        <?php self::header_nav(); ?>
                        <?php self::mobile_drawer(); ?>
                </div>
                <?php
        }

        /**
         * Announcement bar.
         */
        public static function announcement_bar(): void {
                if ( ! self::flag( 'header.show_announcement', true ) ) {
                        return;
                }
                ?>
                <div class="vgl-announce">
                        <div class="vgl-container">
                                <p class="vgl-announce__text"><?php echo esc_html( self::announcement_text() ); ?></p>
                                <nav class="vgl-announce__links" aria-label="<?php esc_attr_e( 'لینک‌های سریع', 'virgol-child' ); ?>">
                                        <a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>"><?php esc_html_e( 'پیگیری سفارش', 'virgol-child' ); ?></a>
                                        <a href="<?php echo esc_url( home_url( '/my-account/' ) ); ?>"><?php esc_html_e( 'تماس با ما', 'virgol-child' ); ?></a>
                                </nav>
                        </div>
                </div>
                <?php
        }

        /**
         * Main header row: logo | search | actions.
         */
        private static function header_main(): void {
                ?>
                <div class="vgl-header vgl-header--main">
                        <div class="vgl-container vgl-header__row">
                                <?php self::component_burger(); ?>
                                <?php self::component_logo(); ?>
                                <?php if ( self::flag( 'header.show_search', true ) ) : ?>
                                <?php self::component_search(); ?>
                                <?php endif; ?>
                                <div class="vgl-actions">
                                        <?php self::component_account(); ?>
                                        <?php self::component_wishlist(); ?>
                                        <?php self::component_cart(); ?>
                                </div>
                        </div>
                </div>
                <?php
        }

        /*
         * ------------------------------------------------------------------
         * HEADER COMPONENTS
         *
         * One implementation per component, shared by the legacy header and the
         * Header Builder renderer, so a builder layout and the default header can
         * never drift apart.
         * ------------------------------------------------------------------
         */

        /**
         * Mobile drawer trigger.
         */
        public static function component_burger(): void {
                ?>
                <button class="vgl-burger" type="button" aria-label="<?php esc_attr_e( 'منوی موبایل', 'virgol-child' ); ?>" data-virgol-drawer="open">
                        <span></span><span></span><span></span>
                </button>
                <?php
        }

        /**
         * Logo component.
         */
        public static function component_logo(): void {
                self::logo();
        }

        /**
         * Search component (wrapper + form).
         */
        public static function component_search(): void {
                ?>
                <div class="vgl-search" role="search">
                        <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-virgol-search>
                                <input type="search" name="s" placeholder="<?php esc_attr_e( 'جستجوی محصولات، دسته‌ها و برندها…', 'virgol-child' ); ?>" aria-label="<?php esc_attr_e( 'جستجو', 'virgol-child' ); ?>" autocomplete="off" />
                                <input type="hidden" name="post_type" value="product" />
                                <button type="submit" aria-label="<?php esc_attr_e( 'جستجو', 'virgol-child' ); ?>">
                                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M21 21l-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z"/></svg>
                                </button>
                        </form>
                </div>
                <?php
        }

        /**
         * Account link component.
         */
        public static function component_account(): void {
                ?>
                <a class="vgl-action" href="<?php echo esc_url( self::account_url() ); ?>" title="<?php esc_attr_e( 'حساب کاربری', 'virgol-child' ); ?>">
                        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9a8 8 0 0 1 16 0"/></svg>
                        <span class="vgl-action__label"><?php esc_html_e( 'ورود / ثبت‌نام', 'virgol-child' ); ?></span>
                </a>
                <?php
        }

        /**
         * Wishlist link component.
         */
        public static function component_wishlist(): void {
                $wishlist_url = self::wishlist_url();
                ?>
                <a class="vgl-action vgl-action--wishlist" href="<?php echo esc_url( $wishlist_url ); ?>" title="<?php esc_attr_e( 'علاقه‌مندی‌ها', 'virgol-child' ); ?>">
                        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" d="M12 20.5C7 16.5 3 13.3 3 9.5 3 6.5 5.4 4.5 8 4.5c1.6 0 3 .8 4 2 1-1.2 2.4-2 4-2 2.6 0 5 2 5 5 0 3.8-4 7-9 11Z"/></svg>
                        <span class="vgl-action__label"><?php esc_html_e( 'علاقه‌مندی', 'virgol-child' ); ?></span>
                </a>
                <?php
        }

        /**
         * Cart link component (badge + total).
         */
        public static function component_cart(): void {
                ?>
                <a class="vgl-action vgl-action--cart" href="<?php echo esc_url( self::cart_url() ); ?>" title="<?php esc_attr_e( 'سبد خرید', 'virgol-child' ); ?>">
                        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1.5 12.5a1 1 0 0 1-1 1.1H5.5a1 1 0 0 1-1-1.1L6 7Zm2 0a4 4 0 1 1 8 0"/></svg>
                        <span class="vgl-cart-badge-wrap"><?php echo self::cart_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in method. ?></span>
                        <span class="vgl-cart-total"><?php echo wp_kses_post( self::cart_total() ); // Woo-generated price HTML, sanitized. ?></span>
                </a>
                <?php
        }

        /**
         * NAV bar with mega menu (desktop).
         */
        public static function header_nav(): void {
                ?>
                <div class="vgl-header vgl-header--nav">
                        <div class="vgl-container vgl-header__navrow">
                                <nav class="vgl-nav" aria-label="<?php esc_attr_e( 'منوی اصلی', 'virgol-child' ); ?>">
                                        <?php self::primary_menu(); ?>
                                </nav>
                                <a class="vgl-hot-link" href="<?php echo esc_url( home_url( '/shop/?on_sale=1' ) ); ?>">
                                        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z"/></svg>
                                        <?php esc_html_e( 'فروش ویژه', 'virgol-child' ); ?>
                                </a>
                        </div>
                </div>
                <?php
        }

        /**
         * Primary menu: WP menu assigned to `virgol-primary`, or auto-built
         * product-category mega menu (demo contract: rich navigation out of the box).
         */
        private static function primary_menu(): void {
                if ( has_nav_menu( 'virgol-primary' ) ) {
                        wp_nav_menu(
                                array(
                                        'theme_location' => 'virgol-primary',
                                        'menu_class'     => 'vgl-menu',
                                        'container'      => false,
                                        'walker'         => new MegaWalker(),
                                        'depth'          => 2,
                                        'fallback_cb'    => false,
                                )
                        );

                        return;
                }

                self::fallback_menu();
        }

        /**
         * Auto mega menu from product categories.
         */
        private static function fallback_menu(): void {
                $terms = get_terms(
                        array(
                                'taxonomy'   => 'product_cat',
                                'hide_empty' => true,
                                'parent'     => 0,
                                'number'     => 7,
                                'orderby'    => 'menu_order',
                        )
                );

                if ( is_wp_error( $terms ) || ! $terms ) {
                        ?>
                        <ul class="vgl-menu">
                                <li><a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>"><?php esc_html_e( 'فروشگاه', 'virgol-child' ); ?></a></li>
                        </ul>
                        <?php
                        return;
                }

                echo '<ul class="vgl-menu">';
                foreach ( $terms as $term ) {
                        $children = get_terms(
                                array(
                                        'taxonomy'   => 'product_cat',
                                        'hide_empty' => false,
                                        'parent'     => $term->term_id,
                                        'number'     => 8,
                                )
                        );
                        $has_mega = ! is_wp_error( $children ) && $children;

                        echo '<li class="vgl-menu__item' . ( $has_mega ? ' vgl-menu__item--mega' : '' ) . '">';
                        echo '<a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';

                        if ( $has_mega ) {
                                echo '<div class="vgl-mega"><div class="vgl-container"><ul class="vgl-mega__cols">';
                                foreach ( $children as $child ) {
                                        echo '<li><a href="' . esc_url( get_term_link( $child ) ) . '">' . esc_html( $child->name ) . '</a></li>';
                                }
                                echo '</ul>';
                                echo '<a class="vgl-mega__all" href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html__( 'مشاهده همه محصولات این دسته', 'virgol-child' ) . '</a>';
                                echo '</div></div>';
                        }
                        echo '</li>';
                }
                echo '</ul>';
        }

        /**
         * Mobile off-canvas drawer.
         */
        public static function mobile_drawer(): void {
                ?>
                <div class="vgl-drawer" data-virgol-drawer-panel hidden>
                        <div class="vgl-drawer__backdrop" data-virgol-drawer="close"></div>
                        <div class="vgl-drawer__panel" role="dialog" aria-label="<?php esc_attr_e( 'منو', 'virgol-child' ); ?>">
                                <div class="vgl-drawer__head">
                                        <?php self::logo( true ); ?>
                                        <button class="vgl-drawer__close" type="button" data-virgol-drawer="close" aria-label="<?php esc_attr_e( 'بستن', 'virgol-child' ); ?>">&times;</button>
                                </div>
                                <div class="vgl-drawer__body">
                                        <?php self::drawer_menu(); ?>
                                        <div class="vgl-drawer__actions">
                                                <a class="virgol-btn virgol-btn--primary" href="<?php echo esc_url( self::account_url() ); ?>"><?php esc_html_e( 'ورود / ثبت‌نام', 'virgol-child' ); ?></a>
                                                <a class="virgol-btn virgol-btn--outline" href="<?php echo esc_url( self::cart_url() ); ?>"><?php esc_html_e( 'سبد خرید', 'virgol-child' ); ?></a>
                                        </div>
                                </div>
                        </div>
                </div>
                <?php
        }

        /**
         * Drawer menu (flat, two levels).
         */
        private static function drawer_menu(): void {
                $terms = get_terms(
                        array(
                                'taxonomy'   => 'product_cat',
                                'hide_empty' => true,
                                'parent'     => 0,
                                'number'     => 12,
                                'orderby'    => 'menu_order',
                        )
                );

                if ( is_wp_error( $terms ) || ! $terms ) {
                        return;
                }

                echo '<ul class="vgl-drawer__menu">';
                foreach ( $terms as $term ) {
                        echo '<li><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a></li>';
                }
                echo '</ul>';
        }

        /**
         * VIRGOL logotype (inline SVG - no external image dependency).
         *
         * @param bool $compact Compact variant for drawer.
         */
        public static function logo( bool $compact = false ): void {
                ?>
                <a class="vgl-logo<?php echo $compact ? ' vgl-logo--compact' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="VIRGOL">
                        <svg class="vgl-logo__mark" viewBox="0 0 48 48" width="40" height="40" aria-hidden="true">
                                <rect x="2" y="2" width="44" height="44" rx="12" fill="#0f5ef7"/>
                                <path d="M14 15l10 19 10-19" fill="none" stroke="#fff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="vgl-logo__text">
                                <strong>VIRGOL</strong>
                                <small><?php esc_html_e( 'فروشگاه آنلاین', 'virgol-child' ); ?></small>
                        </span>
                </a>
                <?php
        }

        /**
         * ------------------------------------------------------------------
         * PAGE TITLE BAND (inner pages only)
         * ------------------------------------------------------------------
         */
        public static function page_title_band(): void {
                if ( is_front_page() ) {
                        return;
                }

                ?>
                <div class="vgl-pageband">
                        <div class="vgl-container">
                                <?php echo self::breadcrumb(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- all parts escaped in method. ?>
                        </div>
                </div>
                <?php
        }

        /**
         * Breadcrumb: Woo trail on Woo pages, else Home / Title.
         */
        private static function breadcrumb(): string {
                $out = '<nav class="vgl-breadcrumb" aria-label="مسیر صفحه">';
                $out .= '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'خانه', 'virgol-child' ) . '</a>';
                $sep = '<span class="vgl-breadcrumb__sep">›</span>';

                if ( function_exists( 'is_product' ) && ( is_shop() || is_product_taxonomy() || is_product() || is_cart() || is_checkout() || is_account_page() || ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() ) ) ) {
                        $out .= $sep;

                        if ( is_product() || is_shop() || is_product_taxonomy() ) {
                                woocommerce_breadcrumb( array( 'delimiter' => $sep, 'wrap_before' => '', 'wrap_after' => '' ) );
                                $out .= '</nav>';

                                return $out;
                        }
                }

                $title = wp_title( '', false );
                if ( '' === $title ) {
                        $title = get_the_title();
                }
                if ( is_home() ) {
                        $title = __( 'وبلاگ', 'virgol-child' );
                }

                $out .= $sep . '<span>' . esc_html( (string) $title ) . '</span></nav>';

                return $out;
        }

        /**
         * ------------------------------------------------------------------
         * FOOTER
         * ------------------------------------------------------------------
         */
        public static function footer(): void {
                if ( class_exists( '\\VIRGOL\\Core\\Chrome\\FooterLayouts' ) && class_exists( '\\VIRGOL_Child\\Render\\FooterRenderer' ) ) {
                        $layout = \VIRGOL\Core\Chrome\FooterLayouts::for_request();

                        if ( is_array( $layout ) ) {
                                \VIRGOL_Child\Render\FooterRenderer::render( $layout );

                                return;
                        }
                }
                ?>
                <footer class="vgl-footer">
                        <?php self::footer_services(); ?>
                        <?php self::footer_main(); ?>
                        <?php self::footer_payments(); ?>
                        <?php self::footer_copyright(); ?>
                </footer>
                <?php
        }

        /**
         * Services strip (trust anchors).
         */
        public static function footer_services(): void {
                $services = array(
                        array(
                                'icon'  => '<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="M1 16V6a1 1 0 0 1 1-1h12v11H1Zm13-8h4l4 4v4h-8V8ZM5.5 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm12 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg>',
                                'title' => 'ارسال سریع',
                                'desc'  => 'به سراسر کشور، تحویل اکسپرس در تهران',
                        ),
                        array(
                                'icon'  => '<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="M12 2 4 6v6c0 5 3.4 8.4 8 10 4.6-1.6 8-5 8-10V6l-8-4Zm-2.5 10 2 2 4-4"/></svg>',
                                'title' => 'ضمانت اصالت',
                                'desc'  => 'تمام کالاها اورجینال با ضمانت‌نامه رسمی',
                        ),
                        array(
                                'icon'  => '<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5"/><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" d="M12 7v5l3 3"/></svg>',
                                'title' => '۷ روز بازگشت',
                                'desc'  => 'بازگشت کالا بدون قید و شرط تا ۷ روز',
                        ),
                        array(
                                'icon'  => '<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="M21 12a8 8 0 1 0-3 6.2L21 19l-.6-3A8 8 0 0 0 21 12ZM8.5 12h.01M12 12h.01M15.5 12h.01"/></svg>',
                                'title' => 'پشتیبانی ۲۴/۷',
                                'desc'  => 'مشاوره تخصصی خرید، هر روز هفته',
                        ),
                );
                ?>
                <div class="vgl-footer__services">
                        <div class="vgl-container">
                                <?php foreach ( $services as $s ) : ?>
                                        <div class="vgl-service">
                                                <span class="vgl-service__icon"><?php echo $s['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static trusted SVG. ?></span>
                                                <span class="vgl-service__text"><strong><?php echo esc_html( $s['title'] ); ?></strong><small><?php echo esc_html( $s['desc'] ); ?></small></span>
                                        </div>
                                <?php endforeach; ?>
                        </div>
                </div>
                <?php
        }

        /**
         * Footer main columns.
         */
        private static function footer_main(): void {
                $cols = array(
                        array(
                                'title' => 'دسترسی سریع',
                                'links' => array(
                                        array( home_url( '/shop/' ), 'همه محصولات' ),
                                        array( home_url( '/shop/?on_sale=1' ), 'تخفیف‌ها و پیشنهاد شگفت‌انگیز' ),
                                        array( home_url( '/product-category/digital/' ), 'کالای دیجیتال' ),
                                        array( home_url( '/product-category/fashion/' ), 'مد و پوشاک' ),
                                        array( home_url( '/shop/?orderby=date' ), 'جدیدترین‌ها' ),
                                ),
                        ),
                        array(
                                'title' => 'خدمات مشتریان',
                                'links' => array(
                                        array( home_url( '/my-account/' ), 'حساب کاربری من' ),
                                        array( home_url( '/my-account/orders/' ), 'پیگیری سفارش' ),
                                        array( home_url( '/my-account/virgol-wallet/' ), 'کیف پول ویروگل' ),
                                        array( home_url( '/my-account/virgol-warranty/' ), 'گارانتی و خدمات پس از فروش' ),
                                        array( home_url( '/cart/' ), 'سبد خرید' ),
                                ),
                        ),
                        array(
                                'title' => 'با ویروگل',
                                'links' => array(
                                        array( home_url( '/about/' ), 'درباره ویروگل' ),
                                        array( home_url( '/contact/' ), 'تماس با ما' ),
                                        array( home_url( '/my-account/' ), 'فرصت‌های همکاری' ),
                                        array( home_url( '/privacy-policy/' ), 'حریم خصوصی' ),
                                        array( home_url( '/terms/' ), 'قوانین و مقررات' ),
                                ),
                        ),
                );
                ?>
                <div class="vgl-footer__main">
                        <div class="vgl-container vgl-footer__grid">
                                <div class="vgl-footer__about">
                                        <?php self::logo(); ?>
                                        <p>ویروگل، فروشگاه آنلاین ایرانی با انتخابی دقیق از کالای دیجیتال، مد و پوشاک، خانه و آشپزخانه و لوازم شخصی؛ تجربه خریدی ساده، سریع و مطمئن.</p>
                                        <p class="vgl-footer__contact">
                                                <span>تهران، خیابان ولیعصر، مجتمع تجاری ویروگل</span>
                                                <span dir="ltr">۰۲۱-۹۱۰۰۲۰۳۰</span>
                                        </p>
                                </div>
                                <?php foreach ( $cols as $col ) : ?>
                                        <div class="vgl-footer__col">
                                                <h4><?php echo esc_html( $col['title'] ); ?></h4>
                                                <ul>
                                                        <?php foreach ( $col['links'] as $link ) : ?>
                                                                <li><a href="<?php echo esc_url( (string) $link[0] ); ?>"><?php echo esc_html( (string) $link[1] ); ?></a></li>
                                                        <?php endforeach; ?>
                                                </ul>
                                        </div>
                                <?php endforeach; ?>
                        </div>
                </div>
                <?php
        }

        /**
         * Payment / trust badges strip.
         */
        public static function footer_payments(): void {
                $badges = array( 'زرین‌پال', 'آیدی‌پی', 'درگاه بانک ملت', 'پرداخت در محل', 'ایران‌مال', 'پست پیشتاز', 'تیپاکس' );
                ?>
                <div class="vgl-footer__payments">
                        <div class="vgl-container">
                                <span class="vgl-footer__payments-label"><?php esc_html_e( 'درگاه‌های پرداخت و ارسال معتبر:', 'virgol-child' ); ?></span>
                                <div class="vgl-footer__badges">
                                        <?php foreach ( $badges as $badge ) : ?>
                                                <span class="vgl-paybadge"><?php echo esc_html( $badge ); ?></span>
                                        <?php endforeach; ?>
                                </div>
                        </div>
                </div>
                <?php
        }

        /**
         * Copyright bar (Jalali year).
         */
        public static function footer_copyright(): void {
                ?>
                <div class="vgl-footer__copyright">
                        <div class="vgl-container">
                                <p>© <?php echo esc_html( self::jalali_year() ); ?> — تمام حقوق برای <strong>ویروگل</strong> محفوظ است. طراحی و توسعه: VIRGOL Commerce</p>
                                <p class="vgl-footer__hint"><?php esc_html_e( 'ساخته‌شده بر پایه WordPress و WooCommerce', 'virgol-child' ); ?></p>
                        </div>
                </div>
                <?php
        }

        /**
         * Account URL (Woo my-account).
         */
        private static function account_url(): string {
                if ( function_exists( 'wc_get_page_permalink' ) ) {
                        return (string) wc_get_page_permalink( 'myaccount' );
                }

                return home_url( '/my-account/' );
        }

        /**
         * Cart URL.
         */
        private static function cart_url(): string {
                if ( function_exists( 'wc_get_page_permalink' ) ) {
                        return (string) wc_get_page_permalink( 'cart' );
                }

                return home_url( '/cart/' );
        }

        /**
         * Wishlist URL: favorites endpoint (matches the module's registered
         * rewrite `favorites`), else my-account.
         */
        private static function wishlist_url(): string {
                if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
                        return (string) wc_get_account_endpoint_url( 'favorites' );
                }

                return home_url( '/my-account/' );
        }
}
