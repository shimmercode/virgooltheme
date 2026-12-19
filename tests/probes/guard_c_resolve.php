<?php
require '/wp/wp-load.php';
wp_set_current_user( 1 );
$url = VIRGOL\Core\CoreGuard::resolve_url();
parse_str( (string) parse_url( html_entity_decode( $url ), PHP_URL_QUERY ), $q ); // wp_nonce_url escapes & for href.
$_GET['action']  = 'virgol_resolve_core_duplicate';
$_GET['_wpnonce'] = $q['_wpnonce'] ?? '';
$_REQUEST = $_GET;
// handle_resolve() deactivates, redirects and exits; that exit IS the success path.
VIRGOL\Core\CoreGuard::handle_resolve();
echo "  FAIL  handler returned without redirecting\n";
