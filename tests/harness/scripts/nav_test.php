<?php
require '/wp/wp-load.php';
$locations = get_nav_menu_locations();
echo "registered locations: " . implode(',', array_keys( get_registered_nav_menus() ) ) . "\n";
echo "assigned locations: " . wp_json_encode( $locations ) . "\n";
echo "has_nav_menu(primary): " . var_export( has_nav_menu('primary'), true ) . "\n";
echo "theme_mods: " . wp_json_encode( get_option( 'theme_mods_virgol' ) ) . "\n";
$menu = wp_get_nav_menu_object( 'VIRGOL Primary' );
if ( $menu ) {
    echo "menu " . $menu->term_id . " items: " . count( wp_get_nav_menu_items( $menu->term_id ) ) . "\n";
}
$out = wp_nav_menu( array( 'theme_location' => 'primary', 'echo' => false, 'fallback_cb' => false, 'container' => 'nav', 'container_class' => 'vg-nav', 'menu_class' => 'vg-nav__list' ) );
echo "wp_nav_menu output length: " . strlen( (string) $out ) . "\n";
echo substr( (string) $out, 0, 400 ) . "\n";
