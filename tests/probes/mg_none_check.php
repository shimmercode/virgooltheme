<?php
require '/wp/wp-load.php';
$routes = array_keys( rest_get_server()->get_routes() );
$has = function ( $n ) use ( $routes ) { foreach ( $routes as $r ) { if ( false !== stripos( $r, $n ) ) { return true; } } return false; };
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }
chk( ! $has( '/wallet/me' ) && ! $has( '/price-alerts' ) && ! $has( '/otp' ) && ! $has( '/loyalty' ), 'no module routes when every module is disabled' );
delete_option( \VIRGOL\Core\ModuleRegistry::ACTIVE_OPTION );
echo "  INFO  restored default-on state\n";
echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
