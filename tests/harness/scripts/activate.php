<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/nav-menu.php';
require_once ABSPATH . 'wp-admin/includes/post.php';

switch_theme( 'virgol' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'blogname', 'VIRGOL Demo' );

// Menu with real items.
$menu = wp_get_nav_menu_object( 'VIRGOL Primary' );
if ( ! $menu ) {
    $menu_id = wp_create_nav_menu( 'VIRGOL Primary' );
    foreach ( array( array( 'Home', '/' ), array( 'Blog', '/?page_id=0' ) ) as $item ) {
        wp_update_nav_menu_item( $menu_id, 0, array(
            'menu-item-title'  => $item[0],
            'menu-item-url'    => home_url( $item[1] ),
            'menu-item-status' => 'publish',
        ) );
    }
} else {
    $menu_id = $menu->term_id;
}

// Content.
$about = get_page_by_path( 'about' );
if ( ! $about ) {
    $page_id = wp_insert_post( array(
        'post_title'   => 'About VIRGOL',
        'post_content' => 'VIRGOL is an independent WooCommerce theme. This page exists to verify the page template.',
        'post_status'  => 'publish',
        'post_type'    => 'page',
    ) );
} else {
    $page_id = $about->ID;
}

wp_update_nav_menu_item( $menu_id, 0, array(
    'menu-item-title'     => 'About',
    'menu-item-object'    => 'page',
    'menu-item-object-id' => $page_id,
    'menu-item-type'      => 'post_type',
    'menu-item-status'    => 'publish',
) );

$post = get_page_by_path( 'hello-virgol', OBJECT, 'post' );
if ( ! $post ) {
    wp_insert_post( array(
        'post_title'   => 'Hello VIRGOL',
        'post_name'    => 'hello-virgol',
        'post_content' => 'First post rendered by the VIRGOL single template.',
        'post_status'  => 'publish',
        'post_type'    => 'post',
    ) );
}

set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu_id, 'footer' => $menu_id ) );
flush_rewrite_rules();

echo "stylesheets: " . get_option( 'stylesheet' ) . " / template: " . get_option( 'template' ) . "\n";
echo "theme object: " . wp_get_theme()->get( 'Name' ) . " " . wp_get_theme()->get( 'Version' ) . "\n";
echo "menu id: $menu_id\n";
echo "page id: $page_id\n";
echo "menu items: " . count( wp_get_nav_menu_items( $menu_id ) ) . "\n";
echo "active modules: ";
do_action( 'init' );
$container = \Virgol\Core\Bootstrap::instance()->container();
foreach ( array( 'options', 'tokens', 'builder', 'logger', 'woo.cards' ) as $svc ) {
    echo $svc . '=' . ( $container->has( $svc ) ? 'yes' : 'no' ) . ' ';
}
echo "\n";
echo "settings defaults: primary=" . $container->get( 'options' )->get( 'color_primary' ) . " header=" . $container->get( 'options' )->get( 'header_layout' ) . "\n";
