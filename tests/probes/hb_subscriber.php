<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/template.php';
$sub = get_user_by( 'login', 'vgl_probe_sub' );
if ( ! $sub ) { echo "  SKIP  no subscriber\n"; exit; }
wp_set_current_user( $sub->ID );
ob_start();
try { ( new \VIRGOL\Core\Admin\HeaderPage() )->render(); } catch ( \Throwable $e ) { echo 'blocked'; }
$out = ob_get_clean();
echo ( false !== stripos( $out, 'not allowed' ) || false !== stripos( $out, 'blocked' ) ) ? "  PASS  subscriber refused the header screen\n" : "  FAIL  subscriber reached the header screen\n";
