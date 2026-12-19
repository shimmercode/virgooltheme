<?php
require '/wp/wp-load.php';
update_option( 'WPLANG', '' );
echo "restored locale=" . determine_locale() . " is_rtl=" . var_export( is_rtl(), true ) . "\n";
