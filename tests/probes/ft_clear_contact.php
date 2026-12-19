<?php
require '/wp/wp-load.php';
$raw = (array) get_option( 'virgol_settings_core', array() );
foreach ( array( 'footer.phone', 'footer.email', 'footer.address', 'footer.instagram', 'footer.description' ) as $k ) { unset( $raw[$k] ); }
update_option( 'virgol_settings_core', $raw, false );
echo "  INFO  contact/social settings cleared\n";
