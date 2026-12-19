<?php
ini_set('display_errors','1');
error_reporting(E_ALL);
register_shutdown_function(function(){
  $e = error_get_last();
  if ($e) { fwrite(STDERR, "LAST: {$e['message']} in {$e['file']}:{$e['line']}\n"); }
});
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/nav-menu.php';
wp_set_current_user( 1 );
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

use VIRGOL\Core\Theme\DemoLibrary;
use VIRGOL\Core\Chrome\HeaderLayouts;
use VIRGOL\Core\Chrome\FooterLayouts;

$all = DemoLibrary::all();
chk( isset( $all['virgol-classic'] ), 'manifest library loads (' . count($all) . ' demo)' );
$manifest = DemoLibrary::get( 'virgol-classic' );
chk( array() === DemoLibrary::validate( $manifest ), 'virgol-classic validates' );

// A broken manifest must be rejected, not imported.
$broken = $manifest;
$broken['palette']['primary'] = 'blue';
chk( array() !== DemoLibrary::validate( $broken ), 'invalid colour rejected by validation' );
$broken2 = $manifest; unset( $broken2['menu'] );
chk( array() !== DemoLibrary::validate( $broken2 ), 'missing menu rejected by validation' );

// Reset happens in demo_reset.php, in its own request.
// Release the manifest copies before importing: the WASM memory limit is small and
// holding several decoded manifests while WordPress writes posts can exhaust it.
unset( $broken, $broken2, $all );
$report = DemoLibrary::import( 'virgol-classic' );
chk( ! is_wp_error( $report ), 'import completes' );
chk( in_array( 'design', (array) $report['applied'], true ), 'design identity applied' );
chk( '#0f5ef7' === virgol()->settings()->get( 'design.color_primary' ), 'primary colour written to settings' );
chk( 'vazirmatn' === virgol()->settings()->get( 'design.font_family' ), 'typography written to settings' );

$header = HeaderLayouts::get( 'demo-virgol-classic' );
chk( null !== $header, 'header layout created' );
chk( array( 'logo', 'search', 'account', 'wishlist', 'cart' ) === $header['rows']['main']['components'], 'header components from the manifest' );
chk( true === $header['fallback'], 'demo header is the fallback layout' );

$footer = FooterLayouts::get( 'demo-virgol-classic' );
chk( null !== $footer, 'footer layout created' );
chk( 4 === count( $footer['columns'] ), 'footer columns from the manifest' );

$menu = wp_get_nav_menu_object( DemoLibrary::MENU_NAME );
chk( $menu instanceof WP_Term, 'navigation menu created' );
$items = wp_get_nav_menu_items( $menu->term_id );
chk( 5 === count( (array) $items ), 'menu items created (' . count((array)$items) . ')' );
$parents = 0;
foreach ( (array) $items as $item ) { if ( (int) $item->menu_item_parent > 0 ) { $parents++; } }
chk( 2 === $parents, 'nested menu items linked to their parent' );

$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
chk( isset( $locations['virgol-primary'] ) && (int) $locations['virgol-primary'] === (int) $menu->term_id, 'menu assigned to the primary location' );

chk( null !== get_page_by_path( 'about' ), 'page about created' );
if ( class_exists( 'WooCommerce' ) && defined( 'WC_VERSION' ) ) {
    $created_products = 0;
    $skipped_line     = '';
    foreach ( (array) $report['applied'] as $entry ) {
        if ( 0 === strpos( (string) $entry, 'products:' ) ) { $created_products = (int) substr( (string) $entry, 9 ); }
    }
    foreach ( (array) $report['skipped'] as $entry ) {
        if ( 0 === strpos( (string) $entry, 'products' ) ) { $skipped_line = (string) $entry; }
    }
    chk( $created_products > 0 && '' === $skipped_line, 'demo products created through real WooCommerce (' . $created_products . ')' );

    $demo_products = get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any', 'meta_key' => '_virgol_demo' ) );
    chk( count( $demo_products ) >= $created_products, 'demo products are tagged for clean removal (' . count( $demo_products ) . ')' );

    $GLOBALS['vgl_demo_products_before'] = count( $demo_products );
} else {
    chk( in_array( 'products (WooCommerce is not active)', (array) $report['skipped'], true ), 'product content reported as skipped without WooCommerce (not faked)' );
}

$done = DemoLibrary::completed();
chk( isset( $done['virgol-classic'] ), 'import recorded as completed' );

// Idempotency: a second import must not duplicate anything.
$report2 = DemoLibrary::import( 'virgol-classic' );

if ( isset( $GLOBALS['vgl_demo_products_before'] ) ) {
    $after = get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any', 'meta_key' => '_virgol_demo' ) );
    chk( count( $after ) === (int) $GLOBALS['vgl_demo_products_before'], 're-import does not duplicate demo products (' . (int) $GLOBALS['vgl_demo_products_before'] . ' -> ' . count( $after ) . ')' );
}

$menus = wp_get_nav_menus();
$matches = 0;
foreach ( $menus as $m ) { if ( DemoLibrary::MENU_NAME === $m->name ) { $matches++; } }
chk( 1 === $matches, 'second import does not duplicate the menu' );
$layouts = HeaderLayouts::all();
$demo_layouts = 0;
foreach ( array_keys( $layouts ) as $lid ) { if ( 0 === strpos( $lid, 'demo-virgol-classic' ) ) { $demo_layouts++; } }
chk( 1 === $demo_layouts, 'second import does not duplicate header layouts' );
chk( 5 === count( (array) wp_get_nav_menu_items( $menu->term_id ) ), 'menu item count stable after re-import' );

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
