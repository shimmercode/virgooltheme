<?php
/**
 * Reports whether a real WooCommerce is loaded in the test install.
 *
 * Used by the regression gate to decide between running the store-integration
 * suite and skipping it explicitly (never silently passing).
 */
require '/wp/wp-load.php';

$active = class_exists( 'WooCommerce' ) && defined( 'WC_VERSION' );

echo 'WC_STATE=' . ( $active ? 'active' : 'absent' ) . "\n";
echo 'WC_VERSION=' . ( defined( 'WC_VERSION' ) ? WC_VERSION : '-' ) . "\n";
echo 'WC_PRODUCTS=' . ( $active ? (int) wp_count_posts( 'product' )->publish : 0 ) . "\n";
