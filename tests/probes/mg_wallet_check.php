<?php
require '/wp/wp-load.php';
$routes = array_keys( rest_get_server()->get_routes() );
$has = function ( $n ) use ( $routes ) { foreach ( $routes as $r ) { if ( false !== stripos( $r, $n ) ) { return true; } } return false; };
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }
chk( $has( '/wallet/me' ), 'wallet route present when wallet is the only active module' );
chk( ! $has( '/price-alerts' ), 'price-alert route absent when disabled' );
chk( ! $has( '/otp' ), 'otp route absent when disabled' );
chk( ! $has( '/loyalty' ), 'loyalty route absent when disabled' );
update_option( \VIRGOL\Core\ModuleRegistry::ACTIVE_OPTION, array(), false );
echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
