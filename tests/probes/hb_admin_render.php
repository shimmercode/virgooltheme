<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/template.php';
wp_set_current_user( 1 );
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

$page = new \VIRGOL\Core\Admin\HeaderPage();
ob_start(); $page->render(); $list = ob_get_clean();
chk( strlen($list) > 500, 'header list screen renders (' . strlen($list) . ' bytes)' );
chk( false !== strpos($list, 'سازنده هدر'), 'screen title present' );
chk( false !== strpos($list, 'Promo') || false !== strpos($list, 'هدر پیش‌فرض'), 'stored layouts listed' );
chk( false !== strpos($list, 'virgol_header_duplicate'), 'duplicate action linked' );
chk( false !== strpos($list, '_wpnonce='), 'actions are nonce protected' );

$_GET['layout'] = 'promo';
ob_start(); $page->render(); $form = ob_get_clean();
chk( strlen($form) > 2000, 'edit form renders (' . strlen($form) . ' bytes)' );
foreach ( array( 'name="conditions[]"', 'name="rows[main][components][]"', 'name="style[bg]"', 'name="priority"', 'name="mobile"', 'name="visibility[]"' ) as $needle ) {
    chk( false !== strpos($form, $needle), "form field $needle" );
}
chk( false !== strpos($form, 'value="#123456"'), 'existing style value pre-filled' );

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
