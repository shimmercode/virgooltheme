<?php
require '/wp/wp-load.php';
foreach ( array( 'post', 'page' ) as $type ) {
    foreach ( get_posts( array( 'post_type' => $type, 'numberposts' => 5, 'post_status' => 'publish' ) ) as $p ) {
        echo $type . ' | ' . get_permalink( $p ) . ' | ' . get_post_status( $p ) . "\n";
    }
}
echo "show_on_front: " . get_option('show_on_front') . " page_on_front: " . get_option('page_on_front') . "\n";
echo "WPLANG: " . get_option('WPLANG') . "\n";
echo "rewrite ok: " . ( get_option('permalink_structure') ?: 'plain' ) . "\n";
