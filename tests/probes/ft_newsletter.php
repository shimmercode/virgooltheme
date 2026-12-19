<?php
require '/wp/wp-load.php';
$GLOBALS['virgol_nl'] = '';
add_action( 'virgol/footer/newsletter_signup', function ( $email ) { file_put_contents( '/wp/render/newsletter.txt', $email ); } );
$_POST = array( '_wpnonce' => wp_create_nonce('virgol_footer_newsletter'), 'email' => 'buyer@example.test' );
$_REQUEST = $_POST;
// Nopriv handler is the public path; both share the same contract.
do_action( 'admin_post_nopriv_virgol_footer_newsletter' );
echo "  FAIL  newsletter handler returned without redirecting\n";
