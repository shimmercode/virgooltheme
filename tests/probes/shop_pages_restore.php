<?php
/** Removes the temporary pagination fixture installed by shop_pages_setup.php. */
require '/wp/wp-load.php';

$mu = WP_CONTENT_DIR . '/mu-plugins/zz-virgol-test-pagination.php';

if ( is_file( $mu ) ) {
	unlink( $mu );
}

echo "SHOP_PAGES=restored (fixture removed)\n";
