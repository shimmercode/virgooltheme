<?php
require '/wp/wp-load.php';
wp_set_current_user( 1 );
$_POST = array(
    'action'       => 'virgol_header_save',
    'layout_id'    => 'admin-made',
    'name'         => 'Admin Made',
    '_wpnonce'     => wp_create_nonce( \VIRGOL\Core\Admin\HeaderPage::NONCE ),
    'conditions'   => array( 'front', 'not-a-condition' ),
    'rows'         => array(
        'main' => array( 'components' => array( 'logo', 'cart', 'bogus-component' ), 'align' => 'center' ),
        'bottom' => array( 'components' => array( 'nav' ), 'align' => 'start' ),
    ),
    'sticky'       => '1',
    'mobile'       => 'inline',
    'visibility'   => array( 'desktop', 'tablet' ),
    'priority'     => '5',
    'style'        => array( 'bg' => '#ABCDEF', 'text' => 'not-a-colour', 'height' => '999', 'border_width' => '0', 'radius' => '4', 'shadow' => 'md' ),
);
$_REQUEST = $_POST;
\VIRGOL\Core\Admin\HeaderPage::handle_save(); // redirects + exits
echo "  FAIL  save handler returned without redirecting\n";
