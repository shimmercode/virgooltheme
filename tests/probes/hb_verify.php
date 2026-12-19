<?php
require '/wp/wp-load.php';
use VIRGOL\Core\Chrome\HeaderLayouts;
HeaderLayouts::flush();
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

$l = HeaderLayouts::get( 'admin-made' );
chk( null !== $l, 'layout saved through the admin handler' );
if ( $l ) {
    chk( 'Admin Made' === $l['name'], 'name persisted' );
    chk( in_array( 'front', $l['conditions'], true ) && ! in_array( 'not-a-condition', $l['conditions'], true ), 'unknown condition dropped, real one kept' );
    chk( array( 'logo', 'cart' ) === $l['rows']['main']['components'], 'unknown component dropped, order preserved' );
    chk( 'center' === $l['rows']['main']['align'], 'alignment persisted' );
    chk( '#abcdef' === $l['style']['bg'], 'colour normalised to lowercase' );
    chk( '' === $l['style']['text'], 'invalid colour rejected instead of stored' );
    chk( 200 === $l['style']['height'], 'height clamped to the 200px maximum' );
    chk( 5 === $l['priority'], 'priority persisted (outranks the promo header)' );
    chk( false === $l['visibility']['mobile'] && true === $l['visibility']['desktop'], 'device visibility persisted' );
    chk( 'inline' === $l['mobile'], 'mobile behaviour persisted' );
}

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
