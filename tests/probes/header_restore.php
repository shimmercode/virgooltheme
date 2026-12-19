<?php
require '/wp/wp-load.php';
$raw = (array) get_option( 'virgol_settings_core', array() );
foreach ( array( 'header.announcement_text', 'header.show_search', 'header.sticky', 'header.show_announcement' ) as $k ) {
        unset( $raw[ $k ] );
}
update_option( 'virgol_settings_core', $raw, false );
echo "  INFO  header settings restored to defaults\n";
