<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/nav-menu.php';
wp_set_current_user( 1 );
use VIRGOL\Core\Theme\DemoLibrary;

$menu = wp_get_nav_menu_object( DemoLibrary::MENU_NAME );
if ( $menu ) { wp_delete_nav_menu( $menu->term_id ); }
\VIRGOL\Core\Chrome\HeaderLayouts::delete( 'demo-virgol-classic' );
\VIRGOL\Core\Chrome\FooterLayouts::delete( 'demo-virgol-classic' );
foreach ( array( 'about', 'contact' ) as $slug ) {
    $p = get_page_by_path( $slug );
    if ( $p instanceof WP_Post ) { wp_delete_post( $p->ID, true ); }
}
delete_option( DemoLibrary::OPTION );
echo "  INFO  demo state reset\n";
