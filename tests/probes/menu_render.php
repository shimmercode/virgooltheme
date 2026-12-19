<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/nav-menu.php';
wp_set_current_user( 1 );
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

// Rebuild a deterministic menu.
$existing = wp_get_nav_menu_object( 'virgol-mega-test' );
if ( $existing ) { wp_delete_nav_menu( $existing->term_id ); }
$menu_id = wp_create_nav_menu( 'virgol-mega-test' );

$shop = wp_update_nav_menu_item( $menu_id, 0, array(
    'menu-item-title'  => 'فروشگاه',
    'menu-item-url'    => home_url( '/shop/' ),
    'menu-item-status' => 'publish',
) );
$cat_a = wp_update_nav_menu_item( $menu_id, 0, array(
    'menu-item-title'     => 'کالای دیجیتال',
    'menu-item-url'       => home_url( '/product-category/digital/' ),
    'menu-item-parent-id' => $shop,
    'menu-item-status'    => 'publish',
) );
$sub_a1 = wp_update_nav_menu_item( $menu_id, 0, array(
    'menu-item-title'     => 'گوشی موبایل',
    'menu-item-url'       => home_url( '/product-category/mobile/' ),
    'menu-item-parent-id' => $cat_a,
    'menu-item-status'    => 'publish',
) );
$cat_b = wp_update_nav_menu_item( $menu_id, 0, array(
    'menu-item-title'     => 'مد و پوشاک',
    'menu-item-url'       => home_url( '/product-category/fashion/' ),
    'menu-item-parent-id' => $shop,
    'menu-item-status'    => 'publish',
) );
$blog = wp_update_nav_menu_item( $menu_id, 0, array(
    'menu-item-title'  => 'وبلاگ',
    'menu-item-url'    => home_url( '/blog/' ),
    'menu-item-status' => 'publish',
) );

// Item fields, including values that must be sanitised.
$_POST = array(
    'virgol_menu_cols'       => array( $shop => '3' ),
    'virgol_menu_icon'       => array( $shop => 'dashicons-cart' ),
    'virgol_menu_badge'      => array( $shop => 'پیشنهاد' ),
    'virgol_menu_badge_tone' => array( $shop => 'hot' ),
    'virgol_menu_featured'   => array( $shop => '9999' ),   // no such product
    'virgol_menu_banner'     => array( $shop => '0' ),
    'virgol_menu_banner_url' => array( $shop => 'javascript:alert(1)' ),
);
\VIRGOL_Child\Render\MenuItemFields::save_fields( $menu_id, $shop );

// Out-of-range values on another item.
$_POST = array(
    'virgol_menu_cols'       => array( $blog => '99' ),
    'virgol_menu_badge_tone' => array( $blog => 'nonsense' ),
    'virgol_menu_icon'       => array( $blog => 'not a class!' ),
);
\VIRGOL_Child\Render\MenuItemFields::save_fields( $menu_id, $blog );

$meta = \VIRGOL_Child\Render\MenuItemFields::get( $blog );
chk( 4 === $meta['_virgol_cols'], 'column count clamped to 4 (was 99)' );
chk( 'hot' === $meta['_virgol_badge_tone'], 'invalid badge tone falls back to hot' );
chk( 'notaclass' === $meta['_virgol_icon'], 'icon sanitised to a class name' );

$shop_meta = \VIRGOL_Child\Render\MenuItemFields::get( $shop );
chk( 'javascript:alert(1)' !== $shop_meta['_virgol_banner_url'], 'javascript: banner URL rejected' );
chk( 9999 === $shop_meta['_virgol_featured'], 'featured product id stored as an integer' );

ob_start();
wp_nav_menu( array(
    'menu'        => $menu_id,
    'container'   => false,
    'menu_class'  => 'vgl-menu',
    'walker'      => new \VIRGOL_Child\Render\MegaWalker(),
    'depth'       => 3,
    'fallback_cb' => false,
) );
$html = ob_get_clean();

chk( false !== strpos( $html, 'vgl-menu__item--mega' ), 'parent item marked as mega' );
chk( false !== strpos( $html, 'data-cols="3"' ), 'panel carries the configured column count' );
chk( false !== strpos( $html, 'vgl-mega__cols' ), 'panel columns list rendered' );
chk( false !== strpos( $html, 'aria-expanded="false"' ), 'toggle exposes aria-expanded' );
chk( false !== strpos( $html, 'aria-controls="vgl-mega-' . $shop . '"' ), 'toggle points at the panel id' );
chk( false !== strpos( $html, 'aria-haspopup="true"' ), 'toggle advertises the popup' );
chk( false !== strpos( $html, 'vgl-mega__sub' ), 'nested submenu rendered for depth 3' );
chk( false !== strpos( $html, 'dashicons-cart' ), 'icon class rendered' );
chk( false !== strpos( $html, 'vgl-menu__badge--hot' ) && false !== strpos( $html, 'پیشنهاد' ), 'badge text and tone rendered' );
chk( false !== strpos( $html, 'گوشی موبایل' ), 'third-level link present' );
chk( false === strpos( $html, 'vgl-mega__featured' ), 'no featured slot for a product that does not exist' );
chk( false === strpos( $html, 'vgl-mega__banner' ), 'no banner slot without an image' );
chk( false === strpos( $html, 'javascript:' ), 'no unsafe URL reached the markup' );

// Mobile drawer reuses the same menu markup.
ob_start();
\VIRGOL_Child\Render\Chrome::mobile_drawer();
$drawer = ob_get_clean();
chk( false !== strpos( $drawer, 'vgl-drawer' ) || false !== strpos( $drawer, 'drawer' ), 'mobile drawer renders' );

wp_delete_nav_menu( $menu_id );
echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
