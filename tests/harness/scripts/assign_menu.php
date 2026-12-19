<?php
require '/wp/wp-load.php';
$menu = wp_get_nav_menu_object( 'VIRGOL Primary' );
if ( ! $menu ) { echo "no menu\n"; exit; }
$locations = get_theme_mod( 'nav_menu_locations', array() );
$locations['primary'] = $menu->term_id;
$locations['footer']  = $menu->term_id;
$locations['mobile']  = $menu->term_id;
set_theme_mod( 'nav_menu_locations', $locations );
echo "has_nav_menu(primary) after set: " . var_export( has_nav_menu('primary'), true ) . "\n";
echo "stored: " . wp_json_encode( get_theme_mod( 'nav_menu_locations' ) ) . "\n";
// Also add a footer widget so the widget area path is exercised.
update_option( 'widget_text', array( 2 => array( 'title' => 'About the store', 'text' => 'Independent WooCommerce theme.' ), '_multiwidget' => 1 ) );
update_option( 'sidebars_widgets', array( 'footer-1' => array( 'text-2' ), 'footer-2' => array(), 'wp_inactive_widgets' => array() ) );
echo "footer-1 active: " . var_export( is_active_sidebar('footer-1'), true ) . "\n";
// Persian preset back on for the RTL/font check.
$options = \Virgol\Core\Bootstrap::instance()->container()->get('options');
$options->update( array_merge( get_option('virgol_settings'), array( 'font_preset' => 'persian', 'header_layout' => 'default' ) ) );
echo "preset: " . $options->get('font_preset') . " layout: " . $options->get('header_layout') . "\n";
