<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/template.php';
wp_set_current_user( 1 );
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }
$page = new \VIRGOL\Core\Admin\FooterPage();
ob_start(); $page->render(); $list = ob_get_clean();
chk( strlen($list) > 400, 'footer list renders (' . strlen($list) . ' bytes)' );
chk( false !== strpos($list, 'سازنده فوتر'), 'screen title present' );
chk( false !== strpos($list, 'Store footer'), 'stored footer listed' );

$_GET['layout'] = 'store';
ob_start(); $page->render(); $form = ob_get_clean();
chk( strlen($form) > 2000, 'footer form renders (' . strlen($form) . ' bytes)' );
foreach ( array( 'name="columns[0][type]"', 'name="columns[1][menu]"', 'name="style[padding]"', 'name="conditions[]"', 'name="copyright"' ) as $needle ) {
    chk( false !== strpos($form, $needle), "form field $needle" );
}
chk( false !== strpos($form, 'value="#102030"'), 'existing style pre-filled' );
echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
