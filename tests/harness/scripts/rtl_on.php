<?php
require '/wp/wp-load.php';
update_option( 'WPLANG', 'fa_IR' );
echo "WPLANG=" . get_option('WPLANG') . "\n";
echo "locale=" . determine_locale() . "\n";
echo "is_rtl=" . var_export( is_rtl(), true ) . "\n";
