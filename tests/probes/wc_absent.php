<?php
/**
 * Graceful-absence probe: the theme must stay stable and must never invent product
 * data when WooCommerce is not loaded.
 *
 * Run with WooCommerce deactivated on disk-present (installed but inactive), which is
 * the realistic "merchant removed the plugin" state.
 */
ini_set('display_errors','1');
error_reporting(E_ALL);
register_shutdown_function(function(){
  $e = error_get_last();
  if ($e) { file_put_contents('php://stderr', "LAST: {$e['message']} in {$e['file']}:{$e['line']}\n"); }
});
require '/wp/wp-load.php';
wp_set_current_user( 1 );

$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

use VIRGOL\Core\Commerce\WooStatus;
use VIRGOL\Core\Commerce\ProductAdapter;
use VIRGOL\Core\Commerce\QueryAdapter;
use VIRGOL\Core\Commerce\VariationAdapter;
use VIRGOL\Core\Commerce\CartAdapter;
use VIRGOL\Core\Commerce\CustomerAdapter;
use VIRGOL\Core\Commerce\Integration;

echo "== Absence ==\n";
chk( ! WooStatus::active(), 'WooCommerce not loaded' );
chk( WooStatus::installed(), 'installed() still true (present on disk, inactive)' );
chk( 'installed' === WooStatus::status()['state'], 'state reports installed-but-inactive' );
chk( '' !== WooStatus::status()['plugin_file'], 'activation target resolved without guessing' );
chk( '' === WooStatus::version(), 'no version invented' );
chk( '' === WooStatus::currency(), 'no currency invented' );
chk( false === WooStatus::cart_available(), 'cart unavailable' );
chk( false === WooStatus::is_product_page(), 'is_product_page false without WooCommerce' );
chk( true === WooStatus::diagnostics()['shim_only'], 'compatibility shims detected and not mistaken for the store' );

echo "== No fabricated data ==\n";
$seed = (array) get_option( 'virgol_seed', array() );
chk( array() === ProductAdapter::get( (int) ( $seed['tee'] ?? 0 ) ), 'existing product id returns no data' );
chk( array() === ProductAdapter::get( 1 ), 'arbitrary id returns no data' );

$q = QueryAdapter::products( array( 'limit' => 4 ) );
chk( array( 'products' => array(), 'total' => 0, 'pages' => 0, 'page' => 1 ) === $q, 'query returns the empty shape, not fake products' );
chk( array() === QueryAdapter::related( 1 ), 'related empty' );
chk( array() === QueryAdapter::linked( 1 ), 'linked empty' );
chk( 0 === QueryAdapter::on_sale_count(), 'on-sale count zero' );
chk( array() === VariationAdapter::variations( 1 ) && array() === VariationAdapter::attributes( 1 ), 'variation data empty' );
chk( array() === CustomerAdapter::orders( 1 ), 'customer orders empty' );

$snap = CartAdapter::snapshot();
chk( false === $snap['available'] && 0 === $snap['count'] && array() === $snap['items'], 'cart snapshot reports unavailable' );
$add = CartAdapter::add( 1, 1 );
chk( false === $add['success'] && 'woocommerce_unavailable' === $add['reason'], 'add-to-cart refuses instead of pretending' );
chk( false === CartAdapter::update( 'x', 1 )['success'], 'update refuses' );
chk( false === CartAdapter::remove( 'x' )['success'], 'remove refuses' );

echo "== Lifecycle ==\n";
chk( Integration::booted(), 'integration still boots without WooCommerce' );
chk( false === Integration::present_at_boot(), 'records that the store was absent at boot' );
chk( 'no' === get_option( 'virgol_woo_present' ), 'presence flag recorded as no' );
chk( false === has_action( 'woocommerce_before_main_content', array( Integration::class, 'before_main_content' ) ), 'no store hooks registered' );

echo "== Admin notice ==\n";
ob_start();
Integration::admin_notice();
$notice = ob_get_clean();
chk( false !== strpos( $notice, 'notice-info' ), 'informational admin notice rendered' );
chk( false !== strpos( $notice, 'plugins.php?action=activate' ) || false !== strpos( $notice, 'plugin-install.php' ), 'notice links to activation/installation, never auto-activates' );
chk( false === strpos( $notice, 'notice-error' ), 'notice is not an error: the site keeps working' );

echo "== Theme still boots ==\n";
chk( function_exists( 'virgol' ) && null !== virgol(), 'core kernel alive' );
chk( '' !== (string) get_option( 'blogname' ), 'WordPress database reachable' );
$theme = wp_get_theme();
chk( 'virgol' === $theme->get_template(), 'VIRGOL is the active theme' );
chk( false !== has_action( 'wp_enqueue_scripts' ), 'frontend asset pipeline still hooked' );

echo "\n" . ( $fails ? "RESULT: {$fails} FAILED\n" : "RESULT: ALL PASSED\n" );
exit( $fails ? 1 : 0 );
