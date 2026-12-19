<?php
require '/wp/wp-load.php';
use VIRGOL\Core\Chrome\HeaderLayouts;
delete_option( HeaderLayouts::OPTION );
HeaderLayouts::flush();
HeaderLayouts::ensure_default();
HeaderLayouts::save( 'promo', array(
    'name'        => 'Promo',
    'rows'        => array(
        'main'   => array( 'components' => array( 'logo', 'account', 'cart' ), 'align' => 'between' ),
        'bottom' => array( 'components' => array( 'nav' ), 'align' => 'start' ),
    ),
    'sticky'      => false,
    'transparent' => true,
    'mobile'      => 'drawer',
    'visibility'  => array( 'desktop' => true, 'tablet' => true, 'mobile' => false ),
    'style'       => array( 'bg' => '#123456', 'text' => '#ffffff', 'height' => 96, 'border_width' => 0, 'radius' => 0, 'shadow' => 'md' ),
    'conditions'  => array( 'front' ),
    'priority'    => 10,
    'fallback'    => false,
) );
echo "  INFO  layouts: " . implode( ', ', array_keys( HeaderLayouts::all() ) ) . "\n";
